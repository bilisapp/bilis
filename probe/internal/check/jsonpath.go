package check

import (
	"bytes"
	"encoding/json"
	"errors"
	"io"
	"reflect"
	"strconv"
	"strings"
)

// pathStep is one hop of a JSON path: an object key or an array index.
type pathStep struct {
	key     string
	index   int
	isIndex bool
}

var (
	errBadPath      = errors.New("unsupported json_path")
	errTrailingData = errors.New("data after the JSON document")
)

// parsePath accepts the subset $.a.b[0].c, $['a'], $["a"] and $.a[2]. A path
// without the leading $ is read as if it had one.
func parsePath(path string) ([]pathStep, error) {
	p := strings.TrimSpace(path)

	switch {
	case p == "$":
		return nil, nil
	case strings.HasPrefix(p, "$"):
		p = p[1:]
	case strings.HasPrefix(p, "["):
	default:
		p = "." + p
	}

	var steps []pathStep

	for len(p) > 0 {
		switch p[0] {
		case '.':
			p = p[1:]
			end := strings.IndexAny(p, ".[")
			if end < 0 {
				end = len(p)
			}

			key := p[:end]
			if key == "" || key == "*" {
				return nil, errBadPath
			}

			steps = append(steps, pathStep{key: key})
			p = p[end:]
		case '[':
			p = p[1:]
			if p == "" {
				return nil, errBadPath
			}

			if q := p[0]; q == '\'' || q == '"' {
				key, rest, ok := readQuoted(p[1:], q)
				if !ok || !strings.HasPrefix(rest, "]") {
					return nil, errBadPath
				}

				steps = append(steps, pathStep{key: key})
				p = rest[1:]

				continue
			}

			end := strings.IndexByte(p, ']')
			if end < 0 {
				return nil, errBadPath
			}

			n, err := strconv.Atoi(p[:end])
			if err != nil || n < 0 {
				return nil, errBadPath
			}

			steps = append(steps, pathStep{index: n, isIndex: true})
			p = p[end+1:]
		default:
			return nil, errBadPath
		}
	}

	return steps, nil
}

// readQuoted reads up to the closing quote q, honouring backslash escapes.
func readQuoted(s string, q byte) (string, string, bool) {
	var b strings.Builder

	for i := 0; i < len(s); i++ {
		switch c := s[i]; {
		case c == '\\' && i+1 < len(s):
			i++
			b.WriteByte(s[i])
		case c == q:
			return b.String(), s[i+1:], true
		default:
			b.WriteByte(c)
		}
	}

	return "", "", false
}

// lookup walks steps through a decoded JSON document.
func lookup(doc any, steps []pathStep) (any, bool) {
	cur := doc

	for _, s := range steps {
		if s.isIndex {
			arr, ok := cur.([]any)
			if !ok || s.index >= len(arr) {
				return nil, false
			}

			cur = arr[s.index]

			continue
		}

		obj, ok := cur.(map[string]any)
		if !ok {
			return nil, false
		}

		cur, ok = obj[s.key]
		if !ok {
			return nil, false
		}
	}

	return cur, true
}

// render turns a found value into the string compared against the
// validation's value: a string by its contents, anything else by its JSON text.
func render(v any) string {
	switch x := v.(type) {
	case string:
		return x
	case json.Number:
		return x.String()
	case bool:
		return strconv.FormatBool(x)
	case nil:
		return "null"
	default:
		var b strings.Builder

		enc := json.NewEncoder(&b)
		enc.SetEscapeHTML(false)

		if err := enc.Encode(x); err != nil {
			return ""
		}

		return strings.TrimSuffix(b.String(), "\n")
	}
}

// matches compares a found value with the validation's value: an object or
// array as JSON, so spacing, key order and escaping do not matter; a scalar by
// its exact text.
func matches(found any, want string) bool {
	switch found.(type) {
	case map[string]any, []any:
		expected, err := decodeJSON([]byte(want))

		return err == nil && reflect.DeepEqual(found, expected)
	default:
		return render(found) == want
	}
}

// decodeJSON decodes body, which must be exactly one JSON document, keeping numbers as their original text.
func decodeJSON(body []byte) (any, error) {
	dec := json.NewDecoder(bytes.NewReader(body))
	dec.UseNumber()

	var doc any
	if err := dec.Decode(&doc); err != nil {
		return nil, err
	}

	if _, err := dec.Token(); !errors.Is(err, io.EOF) {
		return nil, errTrailingData
	}

	return doc, nil
}
