package main

import (
	"bytes"
	"strings"
	"testing"

	"github.com/securescope/securescope/services/scanner-agent/internal/config"
)

func lookup(values map[string]string) config.LookupFunc {
	return func(key string) (string, bool) {
		v, ok := values[key]
		return v, ok
	}
}

var validEnv = map[string]string{config.EnvAPIURL: "https://securescope.example.com/agent"}

func TestVersionFlag(t *testing.T) {
	var stdout, stderr bytes.Buffer

	if code := run([]string{"-version"}, lookup(nil), &stdout, &stderr); code != exitOK {
		t.Fatalf("exit code = %d, want %d", code, exitOK)
	}

	if !strings.HasPrefix(stdout.String(), "securescope-agent ") {
		t.Errorf("stdout = %q, want it to start with %q", stdout.String(), "securescope-agent ")
	}
}

func TestCheckConfigWithValidConfiguration(t *testing.T) {
	var stdout, stderr bytes.Buffer

	if code := run([]string{"-check-config"}, lookup(validEnv), &stdout, &stderr); code != exitOK {
		t.Fatalf("exit code = %d, want %d; stderr: %s", code, exitOK, stderr.String())
	}

	if !strings.Contains(stderr.String(), `"msg":"configuration is valid"`) {
		t.Errorf("stderr = %q, want a JSON log entry for the valid configuration", stderr.String())
	}
}

func TestInvalidConfigurationFails(t *testing.T) {
	var stdout, stderr bytes.Buffer

	code := run([]string{"-check-config"}, lookup(map[string]string{config.EnvAPIURL: "http://insecure.example.com"}), &stdout, &stderr)
	if code != exitInvalidConfig {
		t.Fatalf("exit code = %d, want %d", code, exitInvalidConfig)
	}

	if !strings.Contains(stderr.String(), "must use https") {
		t.Errorf("stderr = %q, want the validation error", stderr.String())
	}
}

func TestRuntimeIsNotImplementedYet(t *testing.T) {
	var stdout, stderr bytes.Buffer

	if code := run(nil, lookup(validEnv), &stdout, &stderr); code != exitNotImplemented {
		t.Fatalf("exit code = %d, want %d", code, exitNotImplemented)
	}
}

func TestUnknownFlagIsAUsageError(t *testing.T) {
	var stdout, stderr bytes.Buffer

	if code := run([]string{"-shell"}, lookup(validEnv), &stdout, &stderr); code != exitUsage {
		t.Fatalf("exit code = %d, want %d", code, exitUsage)
	}
}
