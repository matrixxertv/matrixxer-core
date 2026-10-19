<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
echo function_exists( 'mxkonto_dashboard' ) ? mxkonto_dashboard() : ''; // phpcs:ignore WordPress.Security.EscapeOutput
