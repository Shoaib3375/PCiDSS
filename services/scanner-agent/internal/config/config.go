// Package config loads and validates the agent configuration from environment variables.
package config

import (
	"errors"
	"fmt"
	"net/url"
	"strings"
	"time"
)

// Environment variables read by the agent.
const (
	EnvAPIURL            = "SECURESCOPE_API_URL"
	EnvHeartbeatInterval = "SECURESCOPE_HEARTBEAT_INTERVAL"
)

// Heartbeat interval bounds.
const (
	DefaultHeartbeatInterval = 60 * time.Second
	MinHeartbeatInterval     = 10 * time.Second
	MaxHeartbeatInterval     = time.Hour
)

// Config is a validated agent configuration.
type Config struct {
	// APIURL is the SecureScope agent API endpoint. It always uses HTTPS.
	APIURL *url.URL
	// HeartbeatInterval is how often the agent reports that it is alive.
	HeartbeatInterval time.Duration
}

// LookupFunc returns the value of an environment variable; os.LookupEnv satisfies it.
type LookupFunc func(key string) (string, bool)

// Load reads and validates the configuration. It reports every invalid setting at once.
func Load(lookup LookupFunc) (Config, error) {
	apiURL, urlErr := parseAPIURL(value(lookup, EnvAPIURL))
	interval, intervalErr := parseHeartbeatInterval(value(lookup, EnvHeartbeatInterval))

	if err := errors.Join(urlErr, intervalErr); err != nil {
		return Config{}, err
	}

	return Config{APIURL: apiURL, HeartbeatInterval: interval}, nil
}

func value(lookup LookupFunc, key string) string {
	v, _ := lookup(key)

	return strings.TrimSpace(v)
}

// parseAPIURL never echoes the raw value in errors, because a misconfigured URL may contain a secret.
func parseAPIURL(raw string) (*url.URL, error) {
	if raw == "" {
		return nil, fmt.Errorf("%s is required", EnvAPIURL)
	}

	u, err := url.Parse(raw)
	if err != nil {
		return nil, fmt.Errorf("%s is not a valid URL", EnvAPIURL)
	}

	switch {
	case u.Scheme != "https":
		return nil, fmt.Errorf("%s must use https", EnvAPIURL)
	case u.Hostname() == "":
		return nil, fmt.Errorf("%s must include a host", EnvAPIURL)
	case u.User != nil:
		return nil, fmt.Errorf("%s must not contain credentials", EnvAPIURL)
	case u.RawQuery != "" || u.Fragment != "":
		return nil, fmt.Errorf("%s must not contain a query or fragment", EnvAPIURL)
	}

	return u, nil
}

func parseHeartbeatInterval(raw string) (time.Duration, error) {
	if raw == "" {
		return DefaultHeartbeatInterval, nil
	}

	d, err := time.ParseDuration(raw)
	if err != nil {
		return 0, fmt.Errorf("%s must be a duration such as 60s or 5m", EnvHeartbeatInterval)
	}

	if d < MinHeartbeatInterval || d > MaxHeartbeatInterval {
		return 0, fmt.Errorf("%s must be between %s and %s", EnvHeartbeatInterval, MinHeartbeatInterval, MaxHeartbeatInterval)
	}

	return d, nil
}
