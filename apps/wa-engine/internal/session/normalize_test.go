package session

import "testing"

func TestNormalizePhone(t *testing.T) {
	cases := []struct {
		input string
		want  string
	}{
		{"0812-3456-7890", "6281234567890"},
		{"+62 812 3456 7890", "6281234567890"},
		{"6281234567890@s.whatsapp.net", "6281234567890"},
		{"1203630123456789@g.us", ""},
		{"status@broadcast", ""},
		{"123", ""},
	}

	for _, tc := range cases {
		got := normalizePhone(tc.input)
		if got != tc.want {
			t.Errorf("normalizePhone(%q) = %q; want %q", tc.input, got, tc.want)
		}
	}
}

func TestIsSafeID(t *testing.T) {
	if !isSafeID("01JDXK8V2M9Q4R7P6N5T3W1Y0Z") {
		t.Fatal("expected ULID to be safe")
	}
	if isSafeID("../etc/passwd") {
		t.Fatal("expected path traversal to be rejected")
	}
}
