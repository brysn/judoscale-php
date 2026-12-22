package main

import "testing"

func TestContainer(t *testing.T) {
	for _, c := range []struct {
		env  map[string]string
		name string
	}{
		{map[string]string{"DYNO": "web.2"}, "web.2"},
		{map[string]string{"DYNO": "cron.1"}, "cron.1"},
		{map[string]string{"DYNO": "run.1234"}, "run.1234"},
		{map[string]string{"DYNO": "cron.1", "JUDOSCALE_CONTAINER": "mine"}, "mine"},
		{map[string]string{"RENDER_INSTANCE_ID": "srv-1-abc", "RENDER_SERVICE_ID": "srv-1"}, "abc"},
		{map[string]string{"ECS_CONTAINER_METADATA_URI": "http://169.254.170.2/v3/abc-1"}, "abc-1"},
		{map[string]string{"FLY_MACHINE_ID": "fly"}, "fly"},
		{map[string]string{"RAILWAY_REPLICA_ID": "rail"}, "rail"},
		{map[string]string{"HATCHBOX_SERVER_NAME": "web1"}, "web1"},
		{map[string]string{"CONTAINER": "web-1"}, "web-1"},
		{map[string]string{"CONTAINER": "one-off-12"}, "one-off-12"},
		{nil, "host"},
	} {
		if name := container(func(k string) string { return c.env[k] }, "host"); name != c.name {
			t.Errorf("%v: got %q", c.env, name)
		}
	}
}
