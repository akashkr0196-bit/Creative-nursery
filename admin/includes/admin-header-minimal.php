<?php
/**
 * Minimal admin header for API endpoints
 * Starts session and provides DB connection without HTML output
 */
session_start();
require_once '../../includes/db.php';
