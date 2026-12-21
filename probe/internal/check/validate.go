package check

import (
	"bytes"
	"errors"
	"fmt"
	"io"
	"regexp"
	"strconv"
	"strings"
	"unicode/utf8"

	"github.com/bilisapp/bilis/probe/internal/config"
)

const maxQuoted = 100

// Failure is the first validation that did not hold.
type Failure struct {
	Type    string
	Message string
}

// Validate runs vs in order against body (the first MaxBody bytes) and the
// response's total size, and returns the first failure, or nil when all hold.
// Unknown validation types are ignored.
func Validate(body []byte, size int64, vs []config.Validation) *Failure {
	var doc any
	var docErr error
	decoded := false

	for _, v := range vs {
		var msg string

		switch v.Type {
		case "contains":
			if !bytes.Contains(body, []byte(v.Value)) {
				msg = "body does not contain " + quote(v.Value)
			}
		case "not_contains":
			if bytes.Contains(body, []byte(v.Value)) {
				msg = "body contains " + quote(v.Value)
			}
		case "regex":
			re, err := regexp.Compile(v.Value)
			if err != nil {
				msg = "invalid regex " + quote(v.Value)
			} else if !re.Match(body) {
				msg = "body does not match " + quote(v.Value)
			}
		case "min_size", "max_size":
			msg = checkSize(v, size)
		case "json_path":
			if !decoded {
				doc, docErr = decodeJSON(body)
				decoded = true
			}

			msg = checkJSONPath(v, doc, docErr, size)
		default:
			continue
		}

		if msg != "" {
			return &Failure{Type: v.Type, Message: msg}
		}
	}

	return nil
}

// needsBody reports whether any of vs looks at the body itself rather than
// its size, so a run without one does not have to keep up to MaxBody in memory.
func needsBody(vs []config.Validation) bool {
	for _, v := range vs {
		switch v.Type {
		case "contains", "not_contains", "regex", "json_path":
			return true
		}
	}

	return false
}

func checkSize(v config.Validation, size int64) string {
	limit, err := strconv.ParseInt(strings.TrimSpace(v.Value), 10, 64)
	if err != nil || limit < 0 {
		return fmt.Sprintf("invalid %s %s", v.Type, quote(v.Value))
	}

	if v.Type == "min_size" && size < limit {
		return fmt.Sprintf("body is %d bytes, expected at least %d", size, limit)
	}

	if v.Type == "max_size" && size > limit {
		return fmt.Sprintf("body is %d bytes, expected at most %d", size, limit)
	}

	return ""
}

func checkJSONPath(v config.Validation, doc any, docErr error, size int64) string {
	steps, err := parsePath(v.Path)
	if err != nil {
		return "invalid json_path " + quote(v.Path)
	}

	if docErr != nil {
		// Only a document that was still open where the kept prefix ends failed
		// because of its size; anything else is malformed at any length.
		if size > MaxBody && (errors.Is(docErr, io.ErrUnexpectedEOF) || errors.Is(docErr, io.EOF)) {
			return "body is larger than 5 MiB, cannot read JSON"
		}

		return "body is not valid JSON"
	}

	found, ok := lookup(doc, steps)
	if !ok {
		return truncate(v.Path) + " not found"
	}

	if !matches(found, v.Value) {
		return fmt.Sprintf("%s is %s, expected %s", truncate(v.Path), quote(render(found)), quote(v.Value))
	}

	return ""
}

func quote(s string) string {
	return strconv.Quote(truncate(s))
}

// truncate shortens s to maxQuoted runes, on a rune boundary.
func truncate(s string) string {
	if utf8.RuneCountInString(s) <= maxQuoted {
		return s
	}

	r := []rune(s)

	return string(r[:maxQuoted]) + "…"
}
