// Package version reports build information for the agent binary.
package version

import (
	"fmt"
	"runtime"
)

// Version is the agent release. Release builds set it with:
//
//	go build -ldflags "-X github.com/securescope/securescope/services/scanner-agent/internal/version.Version=v0.1.0"
var Version = "0.0.0-dev"

// String describes the binary, for example "securescope-agent 0.0.0-dev (go1.27.5 linux/amd64)".
func String() string {
	return fmt.Sprintf("securescope-agent %s (%s %s/%s)", Version, runtime.Version(), runtime.GOOS, runtime.GOARCH)
}
