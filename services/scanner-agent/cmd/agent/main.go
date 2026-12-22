// Command securescope-agent is the SecureScope host agent.
//
// The agent is an optional prototype. This build validates its configuration
// and exits; registration, heartbeats and approved checks are not implemented
// yet (see services/scanner-agent/README.md).
package main

import (
	"errors"
	"flag"
	"fmt"
	"io"
	"log/slog"
	"os"

	"github.com/securescope/securescope/services/scanner-agent/internal/config"
	"github.com/securescope/securescope/services/scanner-agent/internal/version"
)

// Exit codes.
const (
	exitOK             = 0
	exitInvalidConfig  = 1
	exitUsage          = 2
	exitNotImplemented = 3
)

func main() {
	os.Exit(run(os.Args[1:], os.LookupEnv, os.Stdout, os.Stderr))
}

func run(args []string, lookup config.LookupFunc, stdout, stderr io.Writer) int {
	flags := flag.NewFlagSet("securescope-agent", flag.ContinueOnError)
	flags.SetOutput(stderr)
	showVersion := flags.Bool("version", false, "print version information and exit")
	checkConfig := flags.Bool("check-config", false, "validate the configuration and exit")

	if err := flags.Parse(args); err != nil {
		if errors.Is(err, flag.ErrHelp) {
			return exitOK
		}

		return exitUsage
	}

	if *showVersion {
		fmt.Fprintln(stdout, version.String())

		return exitOK
	}

	logger := slog.New(slog.NewJSONHandler(stderr, nil))

	cfg, err := config.Load(lookup)
	if err != nil {
		logger.Error("invalid configuration", "error", err.Error())

		return exitInvalidConfig
	}

	if *checkConfig {
		logger.Info("configuration is valid",
			"api_host", cfg.APIURL.Host,
			"heartbeat_interval", cfg.HeartbeatInterval.String(),
		)

		return exitOK
	}

	logger.Error("agent runtime is not implemented yet; use -check-config to validate the configuration",
		"version", version.Version,
	)

	return exitNotImplemented
}
