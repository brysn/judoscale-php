package main

import "strings"

// container returns the name Judoscale should know this instance by. Matches the official
// adapters:
// https://github.com/judoscale/judoscale-ruby/blob/main/judoscale-ruby/lib/judoscale/platform.rb
func container(env func(string) string, hostname string) string {
	if v := env("JUDOSCALE_CONTAINER"); v != "" {
		return v
	}
	if v := env("DYNO"); v != "" {
		return v
	}
	if v := env("RENDER_INSTANCE_ID"); v != "" {
		return strings.TrimPrefix(v, env("RENDER_SERVICE_ID")+"-")
	}
	if v := env("ECS_CONTAINER_METADATA_URI"); v != "" {
		return v[strings.LastIndex(v, "/")+1:]
	}
	for _, key := range []string{"FLY_MACHINE_ID", "RAILWAY_REPLICA_ID", "HATCHBOX_SERVER_NAME"} {
		if v := env(key); v != "" {
			return v
		}
	}
	// Scalingo
	if v := env("CONTAINER"); v != "" {
		return v
	}
	return hostname
}
