package config

import (
	"strings"
	"testing"
	"time"
)

func env(values map[string]string) LookupFunc {
	return func(key string) (string, bool) {
		v, ok := values[key]
		return v, ok
	}
}

func TestLoadValidConfiguration(t *testing.T) {
	cfg, err := Load(env(map[string]string{
		EnvAPIURL:            " https://securescope.example.com/agent ",
		EnvHeartbeatInterval: "5m",
	}))
	if err != nil {
		t.Fatalf("Load() returned error: %v", err)
	}

	if got := cfg.APIURL.String(); got != "https://securescope.example.com/agent" {
		t.Errorf("APIURL = %q, want https://securescope.example.com/agent", got)
	}

	if cfg.HeartbeatInterval != 5*time.Minute {
		t.Errorf("HeartbeatInterval = %s, want 5m0s", cfg.HeartbeatInterval)
	}
}

func TestLoadDefaultsHeartbeatInterval(t *testing.T) {
	cfg, err := Load(env(map[string]string{EnvAPIURL: "https://securescope.example.com"}))
	if err != nil {
		t.Fatalf("Load() returned error: %v", err)
	}

	if cfg.HeartbeatInterval != DefaultHeartbeatInterval {
		t.Errorf("HeartbeatInterval = %s, want %s", cfg.HeartbeatInterval, DefaultHeartbeatInterval)
	}
}

func TestLoadRejectsInvalidConfiguration(t *testing.T) {
	tests := []struct {
		name    string
		values  map[string]string
		wantErr string
	}{
		{"missing URL", map[string]string{}, "SECURESCOPE_API_URL is required"},
		{"plain HTTP", map[string]string{EnvAPIURL: "http://securescope.example.com"}, "must use https"},
		{"no host", map[string]string{EnvAPIURL: "https:///agent"}, "must include a host"},
		{"credentials in URL", map[string]string{EnvAPIURL: "https://agent:s3cret@securescope.example.com"}, "must not contain credentials"},
		{"query string", map[string]string{EnvAPIURL: "https://securescope.example.com/?token=abc"}, "must not contain a query"},
		{"unparseable URL", map[string]string{EnvAPIURL: "https://securescope.example.com/%zz"}, "is not a valid URL"},
		{"bad duration", map[string]string{EnvAPIURL: "https://securescope.example.com", EnvHeartbeatInterval: "often"}, "must be a duration"},
		{"interval too short", map[string]string{EnvAPIURL: "https://securescope.example.com", EnvHeartbeatInterval: "5s"}, "must be between"},
		{"interval too long", map[string]string{EnvAPIURL: "https://securescope.example.com", EnvHeartbeatInterval: "2h"}, "must be between"},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			_, err := Load(env(tt.values))
			if err == nil {
				t.Fatalf("Load() returned no error, want one containing %q", tt.wantErr)
			}

			if !strings.Contains(err.Error(), tt.wantErr) {
				t.Errorf("Load() error = %q, want it to contain %q", err, tt.wantErr)
			}
		})
	}
}

func TestLoadReportsAllErrorsWithoutLeakingSecrets(t *testing.T) {
	_, err := Load(env(map[string]string{
		EnvAPIURL:            "http://agent:s3cret@securescope.example.com",
		EnvHeartbeatInterval: "1s",
	}))
	if err == nil {
		t.Fatal("Load() returned no error")
	}

	msg := err.Error()
	for _, want := range []string{EnvAPIURL, EnvHeartbeatInterval} {
		if !strings.Contains(msg, want) {
			t.Errorf("error %q does not mention %s", msg, want)
		}
	}

	if strings.Contains(msg, "s3cret") {
		t.Errorf("error %q leaks the URL password", msg)
	}
}
