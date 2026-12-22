package main

import "strings"

// container returns the name Judoscale should know this instance by, and whether it can
// serve web requests. Matches the official adapters:
// https://github.com/judoscale/judoscale-ruby/blob/main/judoscale-ruby/lib/judoscale/platform.rb
func container(env func(string) string, hostname string) (name string, web bool) {
	if v := env("JUDOSCALE_CONTAINER"); v != "" {
		return v, true
	}
	// Heroku only routes requests to dynos named "web.N".
	if v := env("DYNO"); v != "" {
		return v, strings.HasPrefix(v, "web.")
	}
	if v := env("RENDER_INSTANCE_ID"); v != "" {
		return strings.TrimPrefix(v, env("RENDER_SERVICE_ID")+"-"), true
	}
	if v := env("ECS_CONTAINER_METADATA_URI"); v != "" {
		return v[strings.LastIndex(v, "/")+1:], true
	}
	for _, key := range []string{"FLY_MACHINE_ID", "RAILWAY_REPLICA_ID", "HATCHBOX_SERVER_NAME"} {
		if v := env(key); v != "" {
			return v, true
		}
	}
	// Scalingo, where one-off containers are named "one-off-N".
	if v := env("CONTAINER"); v != "" {
		return v, !strings.HasPrefix(v, "one-off-")
	}
	return hostname, true
}
