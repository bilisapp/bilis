// Package scheduler runs every target on its interval, at a stable offset
// derived from its key, and hot-reloads the target set by key.
package scheduler

import (
	"context"
	"hash/fnv"
	"sync"
	"sync/atomic"
	"time"

	"github.com/bilisapp/bilis/probe/internal/config"
)

// Clock is the scheduler's view of time, injectable for tests.
type Clock interface {
	Now() time.Time
	After(d time.Duration) <-chan time.Time
}

type realClock struct{}

func (realClock) Now() time.Time                         { return time.Now() }
func (realClock) After(d time.Duration) <-chan time.Time { return time.After(d) }

// RealClock is the wall clock.
var RealClock Clock = realClock{}

// RunFunc executes one run of t. ctx is cancelled only when the probe stops.
type RunFunc func(ctx context.Context, t config.Target, scheduled time.Time)

// Offset is the target's stable position inside its interval:
// FNV-1a 64 of the key, modulo the interval in seconds.
func Offset(key string, intervalSeconds int) int64 {
	h := fnv.New64a()
	_, _ = h.Write([]byte(key))

	return int64(h.Sum64() % uint64(intervalSeconds))
}

// NextRun is the first whole second strictly after `after` whose Unix time
// modulo intervalSeconds equals offset.
func NextRun(after time.Time, intervalSeconds int, offset int64) time.Time {
	iv := int64(intervalSeconds)
	u := after.Unix()
	base := u - ((u%iv)+iv)%iv + offset

	next := time.Unix(base, 0)
	for !next.After(after) {
		next = next.Add(time.Duration(iv) * time.Second)
	}

	return next
}

type job struct {
	target  config.Target
	offset  int64
	cancel  context.CancelFunc
	running atomic.Bool
}

// Scheduler owns one goroutine per target and a semaphore bounding in-flight runs.
type Scheduler struct {
	clock Clock
	run   RunFunc
	sem   chan struct{}

	loopCtx   context.Context
	stopLoops context.CancelFunc
	runCtx    context.Context
	abortRuns context.CancelFunc
	loops     sync.WaitGroup
	inFlight  sync.WaitGroup
	skipped   atomic.Uint64
	mu        sync.Mutex
	jobs      map[string]*job
	stopped   bool
}

// New creates a scheduler allowing at most concurrency runs at once.
func New(clock Clock, concurrency int, run RunFunc) *Scheduler {
	if concurrency < 1 {
		concurrency = 1
	}

	loopCtx, stopLoops := context.WithCancel(context.Background())
	runCtx, abortRuns := context.WithCancel(context.Background())

	return &Scheduler{
		clock:     clock,
		run:       run,
		sem:       make(chan struct{}, concurrency),
		loopCtx:   loopCtx,
		stopLoops: stopLoops,
		runCtx:    runCtx,
		abortRuns: abortRuns,
		jobs:      map[string]*job{},
	}
}

// Apply makes targets the running set: removed keys stop, new keys start and
// unchanged keys keep their schedule (and any in-flight run).
func (s *Scheduler) Apply(targets []config.Target) (added, removed int) {
	s.mu.Lock()
	defer s.mu.Unlock()

	if s.stopped {
		return 0, 0
	}

	want := make(map[string]config.Target, len(targets))
	for _, t := range targets {
		want[t.Key] = t
	}

	for key, j := range s.jobs {
		if _, ok := want[key]; !ok {
			j.cancel()
			delete(s.jobs, key)
			removed++
		}
	}

	for key, t := range want {
		if _, ok := s.jobs[key]; ok {
			continue
		}

		ctx, cancel := context.WithCancel(s.loopCtx)
		j := &job{target: t, offset: Offset(key, t.Interval), cancel: cancel}
		s.jobs[key] = j
		added++

		s.loops.Add(1)
		go s.loop(ctx, j)
	}

	return added, removed
}

// Count is the number of scheduled targets.
func (s *Scheduler) Count() int {
	s.mu.Lock()
	defer s.mu.Unlock()

	return len(s.jobs)
}

// Skipped is how many runs were skipped since start: still in flight when the
// next was due, or unable to get a slot within half an interval.
func (s *Scheduler) Skipped() uint64 {
	return s.skipped.Load()
}

// Stop ends scheduling, lets in-flight runs finish until ctx is done, then
// aborts the rest (an aborted run is not reported).
func (s *Scheduler) Stop(ctx context.Context) {
	s.mu.Lock()
	s.stopped = true
	s.mu.Unlock()

	s.stopLoops()
	s.loops.Wait()

	done := make(chan struct{})
	go func() {
		s.inFlight.Wait()
		close(done)
	}()

	select {
	case <-done:
	case <-ctx.Done():
		s.abortRuns()
		<-done
	}

	s.abortRuns()
}

func (s *Scheduler) loop(ctx context.Context, j *job) {
	defer s.loops.Done()

	iv := j.target.Interval
	last := s.clock.Now()

	for {
		now := s.clock.Now()

		next := NextRun(last, iv, j.offset)
		if next.Before(now) || next.Sub(now) > j.target.IntervalDuration()*3/2 {
			// Woke up late (suspend, clock jumped forward): skip what was missed.
			// Or the clock jumped back, leaving next far ahead: rejoin the
			// schedule. A few milliseconds back (NTP slew) must not count, or
			// the run just dispatched would be repeated.
			next = NextRun(now, iv, j.offset)
		}

		select {
		case <-ctx.Done():
			return
		case <-s.clock.After(next.Sub(now)):
		}

		last = next
		s.dispatch(ctx, j, next)
	}
}

func (s *Scheduler) dispatch(loopCtx context.Context, j *job, scheduled time.Time) {
	if loopCtx.Err() != nil {
		return
	}

	if !j.running.CompareAndSwap(false, true) {
		s.skipped.Add(1)

		return
	}

	s.inFlight.Add(1)

	go func() {
		defer s.inFlight.Done()
		defer j.running.Store(false)

		deadline := scheduled.Add(j.target.IntervalDuration() / 2)
		if !s.acquire(deadline) {
			if s.runCtx.Err() == nil {
				s.skipped.Add(1)
			}

			return
		}

		defer func() { <-s.sem }()

		s.run(s.runCtx, j.target, scheduled)
	}()
}

// acquire takes a run slot, giving up at deadline or on abort.
func (s *Scheduler) acquire(deadline time.Time) bool {
	select {
	case s.sem <- struct{}{}:
		return true
	default:
	}

	wait := deadline.Sub(s.clock.Now())
	if wait <= 0 {
		return false
	}

	select {
	case s.sem <- struct{}{}:
		return true
	case <-s.runCtx.Done():
		return false
	case <-s.clock.After(wait):
		return false
	}
}
