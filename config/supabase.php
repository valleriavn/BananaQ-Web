
<?php

// Prevent direct access to this configuration file.
if (!defined("BANANAQ_APP")) {
    http_response_code(404);
    exit("Not Found");
}

// Supabase project credentials are provided through the environment.
define("SUPABASE_URL", rtrim((string) getenv("SUPABASE_URL"), "/"));
define("SUPABASE_KEY", (string) getenv("SUPABASE_KEY"));

// Supabase REST API endpoint
define(
    "SUPABASE_REST_URL",
    rtrim(SUPABASE_URL, "/") . "/rest/v1"
);

?>
