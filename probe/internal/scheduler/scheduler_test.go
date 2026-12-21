package scheduler

import (
	"context"
	"sync"
	"sync/atomic"
	"testing"
	"time"

	"github.com/bilisapp/bilis/probe/internal/config"
)

type waiter struct {
	at time.Time
	ch chan time.Time
}

type fakeClock struct {
	mu      sync.Mutex
	now     time.Time
	waiters []waiter
}

func (f *fakeClock) Now() time.Time {
	f.mu.Lock()
	defer f.mu.Unlock()

	return f.now
}

func (f *fakeClock) After(d time.Duration) <-chan time.Time {
	f.mu.Lock()
	defer f.mu.Unlock()

	ch := make(chan time.Time, 1)
	if d <= 0 {
		ch <- f.now

		return ch
	}

	f.waiters = append(f.waiters, waiter{at: f.now.Add(d), ch: ch})

	return ch
}

func (f *fakeClock) Advance(d time.Duration) {
	f.mu.Lock()
	defer f.mu.Unlock()

	f.now = f.now.Add(d)

	kept := f.waiters[:0]
	for _, w := range f.waiters {
		if w.at.After(f.now) {
			kept = append(kept, w)

			continue
		}

		w.ch <- f.now
	}

	f.waiters = kept
}

// Jump moves the wall clock without letting time pass: like real timers,
// pending waiters keep their remaining duration.
func (f *fakeClock) Jump(d time.Duration) {
	f.mu.Lock()
	defer f.mu.Unlock()

	f.now = f.now.Add(d)
	for i := range f.waiters {
		f.waiters[i].at = f.waiters[i].at.Add(d)
	}
}

func (f *fakeClock) pending() int {
	f.mu.Lock()
	defer f.mu.Unlock()

	return len(f.waiters)
}

func eventually(t *testing.T, what string, cond func() bool) {
	t.Helper()

	deadline := time.Now().Add(2 * time.Second)
	for !cond() {
		if time.Now().After(deadline) {
			t.Fatalf("timed out waiting for %s", what)
		}

		time.Sleep(time.Millisecond)
	}
}

func tgt(key string) config.Target {
	return config.Target{Key: key, URL: "https://example.com", Method: "GET", Interval: 30, Timeout: 10}
}

func TestOffsetStableAndInRange(t *testing.T) {
	for _, iv := range []int{30, 60, 300} {
		for _, key := range []string{"a", "3f9a0c", "another-key"} {
			o := Offset(key, iv)
			if o < 0 || o >= int64(iv) || o != Offset(key, iv) {
				t.Fatalf("Offset(%q, %d) = %d", key, iv, o)
			}
		}
	}

	// FNV-1a 64 of "a" is 0xaf63dc4c8601ec8c.
	if got := Offset("a", 60); got != int64(uint64(0xaf63dc4c8601ec8c)%60) {
		t.Fatalf("Offset(a, 60) = %d", got)
	}
}

func TestNextRun(t *testing.T) {
	cases := []struct {
		after  int64
		iv     int
		offset int64
		want   int64
	}{
		{1000, 60, 7, 1027},
		{1027, 60, 7, 1087},
		{1026, 60, 7, 1027},
		{1200, 300, 0, 1500},
		{1199, 300, 0, 1200},
	}

	for _, c := range cases {
		got := NextRun(time.Unix(c.after, 0), c.iv, c.offset).Unix()
		if got != c.want {
			t.Errorf("NextRun(%d, %d, %d) = %d, want %d", c.after, c.iv, c.offset, got, c.want)
		}
	}

	// Sub-second positions still land on the next whole aligned second.
	if got := NextRun(time.Unix(1027, 500), 60, 7).Unix(); got != 1087 {
		t.Errorf("got %d", got)
	}
}

// startOneSecondBefore puts the clock one second before key's next due time.
func startOneSecondBefore(key string, iv int) (*fakeClock, time.Time) {
	off := Offset(key, iv)
	due := time.Unix(1_700_000_000-1_700_000_000%int64(iv)+off+int64(iv), 0)

	return &fakeClock{now: due.Add(-time.Second)}, due
}

func TestRunsAtStableOffset(t *testing.T) {
	clock, due := startOneSecondBefore("k1", 30)

	runs := make(chan time.Time, 10)
	s := New(clock, 4, func(_ context.Context, _ config.Target, scheduled time.Time) { runs <- scheduled })

	s.Apply([]config.Target{tgt("k1")})
	eventually(t, "loop to wait", func() bool { return clock.pending() == 1 })

	clock.Advance(time.Second)
	if got := <-runs; !got.Equal(due) {
		t.Fatalf("first run scheduled %v, want %v", got, due)
	}

	eventually(t, "loop to wait again", func() bool { return clock.pending() == 1 })
	clock.Advance(30 * time.Second)

	if got := <-runs; !got.Equal(due.Add(30 * time.Second)) {
		t.Fatalf("second run scheduled %v", got)
	}
	if due.Unix()%30 != Offset("k1", 30) {
		t.Fatalf("due %% interval = %d", due.Unix()%30)
	}

	s.Stop(context.Background())
}

func TestResyncsAfterTheClockJumpsBack(t *testing.T) {
	clock, due := startOneSecondBefore("k1", 30)

	runs := make(chan time.Time, 10)
	s := New(clock, 4, func(_ context.Context, _ config.Target, scheduled time.Time) { runs <- scheduled })
	defer s.Stop(context.Background())

	s.Apply([]config.Target{tgt("k1")})
	eventually(t, "loop to wait", func() bool { return clock.pending() == 1 })

	clock.Jump(-time.Hour)
	clock.Advance(time.Second)
	<-runs
	eventually(t, "loop to wait again", func() bool { return clock.pending() == 1 })

	clock.Advance(30 * time.Second)

	select {
	case got := <-runs:
		if want := due.Add(-time.Hour + 30*time.Second); !got.Equal(want) {
			t.Fatalf("run scheduled %v, want %v", got, want)
		}
	case <-time.After(2 * time.Second):
		t.Fatal("the target went quiet after the clock jumped back")
	}
}

func TestSmallClockCorrectionDoesNotRepeatARun(t *testing.T) {
	clock, due := startOneSecondBefore("k1", 30)

	runs := make(chan time.Time, 10)
	s := New(clock, 4, func(_ context.Context, _ config.Target, scheduled time.Time) { runs <- scheduled })
	defer s.Stop(context.Background())

	s.Apply([]config.Target{tgt("k1")})
	eventually(t, "loop to wait", func() bool { return clock.pending() == 1 })

	clock.Jump(-100 * time.Millisecond)
	clock.Advance(time.Second)
	<-runs
	eventually(t, "loop to wait again", func() bool { return clock.pending() == 1 })

	clock.Advance(30*time.Second + 100*time.Millisecond)
	if got := <-runs; !got.Equal(due.Add(30 * time.Second)) {
		t.Fatalf("second run scheduled %v, want %v", got, due.Add(30*time.Second))
	}
}

func TestSkipsRunStillInFlight(t *testing.T) {
	clock, _ := startOneSecondBefore("k1", 30)

	release := make(chan struct{})
	var calls atomic.Int32
	s := New(clock, 4, func(context.Context, config.Target, time.Time) {
		calls.Add(1)
		<-release
	})

	s.Apply([]config.Target{tgt("k1")})
	eventually(t, "loop to wait", func() bool { return clock.pending() == 1 })
	clock.Advance(time.Second)
	eventually(t, "first run", func() bool { return calls.Load() == 1 })

	eventually(t, "loop to wait again", func() bool { return clock.pending() == 1 })
	clock.Advance(30 * time.Second)
	eventually(t, "skip", func() bool { return s.Skipped() == 1 })

	if calls.Load() != 1 {
		t.Fatalf("calls = %d, want 1 (no concurrent run of one key)", calls.Load())
	}

	close(release)
	s.Stop(context.Background())
}

func TestSkipsWhenNoSlotWithinHalfInterval(t *testing.T) {
	clock := &fakeClock{now: time.Unix(1_700_000_000, 0)}

	var calls atomic.Int32
	s := New(clock, 1, func(context.Context, config.Target, time.Time) { calls.Add(1) })
	s.sem <- struct{}{} // saturate

	j := &job{target: tgt("k1")}
	s.dispatch(context.Background(), j, clock.Now())

	eventually(t, "run to wait for a slot", func() bool { return clock.pending() == 1 })
	clock.Advance(16 * time.Second)
	eventually(t, "skip", func() bool { return s.Skipped() == 1 })

	if calls.Load() != 0 || j.running.Load() {
		t.Fatalf("calls = %d running = %v", calls.Load(), j.running.Load())
	}

	// A slot freed in time lets the run start late.
	s.dispatch(context.Background(), j, clock.Now())
	eventually(t, "run to wait for a slot", func() bool { return clock.pending() == 1 })
	<-s.sem
	eventually(t, "run", func() bool { return calls.Load() == 1 })
}

func TestApplyDiffsByKey(t *testing.T) {
	clock := &fakeClock{now: time.Unix(1_700_000_000, 0)}
	s := New(clock, 4, func(context.Context, config.Target, time.Time) {})

	if added, removed := s.Apply([]config.Target{tgt("a"), tgt("b")}); added != 2 || removed != 0 {
		t.Fatalf("added=%d removed=%d", added, removed)
	}

	s.mu.Lock()
	b := s.jobs["b"]
	s.mu.Unlock()

	if added, removed := s.Apply([]config.Target{tgt("b"), tgt("c")}); added != 1 || removed != 1 {
		t.Fatalf("added=%d removed=%d", added, removed)
	}

	s.mu.Lock()
	_, hasA := s.jobs["a"]
	sameB := s.jobs["b"] == b
	_, hasC := s.jobs["c"]
	s.mu.Unlock()

	if hasA || !sameB || !hasC || s.Count() != 2 {
		t.Fatalf("hasA=%v sameB=%v hasC=%v count=%d", hasA, sameB, hasC, s.Count())
	}

	if added, removed := s.Apply(nil); added != 0 || removed != 2 || s.Count() != 0 {
		t.Fatalf("added=%d removed=%d", added, removed)
	}

	s.Stop(context.Background())

	if added, _ := s.Apply([]config.Target{tgt("z")}); added != 0 {
		t.Fatal("apply after stop must do nothing")
	}
}

func TestRemovedTargetStopsRunning(t *testing.T) {
	clock, _ := startOneSecondBefore("k1", 30)

	var calls atomic.Int32
	s := New(clock, 4, func(context.Context, config.Target, time.Time) { calls.Add(1) })

	s.Apply([]config.Target{tgt("k1")})
	eventually(t, "loop to wait", func() bool { return clock.pending() == 1 })

	s.Apply(nil)
	defer s.Stop(context.Background())

	// The scheduler is still running: only Apply can have ended this loop.
	ended := make(chan struct{})
	go func() {
		s.loops.Wait()
		close(ended)
	}()

	select {
	case <-ended:
	case <-time.After(2 * time.Second):
		t.Fatal("the removed target's loop is still running")
	}

	clock.Advance(time.Minute)
	s.inFlight.Wait()

	if calls.Load() != 0 {
		t.Fatalf("removed target ran %d times", calls.Load())
	}
}

func TestStopAbortsRunsAfterDeadline(t *testing.T) {
	clock, _ := startOneSecondBefore("k1", 30)

	started, aborted := make(chan struct{}), make(chan struct{})
	s := New(clock, 4, func(ctx context.Context, _ config.Target, _ time.Time) {
		close(started)
		<-ctx.Done()
		close(aborted)
	})

	s.Apply([]config.Target{tgt("k1")})
	eventually(t, "loop to wait", func() bool { return clock.pending() == 1 })
	clock.Advance(time.Second)
	<-started

	ctx, cancel := context.WithTimeout(context.Background(), 50*time.Millisecond)
	defer cancel()

	s.Stop(ctx)
	<-aborted
}
