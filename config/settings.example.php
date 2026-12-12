<?php
/**
 * config/settings.example.php - a template for your private settings.
 *
 * Copy this file, name the copy settings.php, and change the values there.
 * Git ignores settings.php, so your passwords never reach GitHub.
 */

// These values match a fresh XAMPP installation.
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'studybloom_db';
const DB_USER = 'root';
const DB_PASSWORD = '';

// Decides when "today" starts and ends.
const TIME_ZONE = 'Asia/Singapore';

// true while developing. On a live website it must be false, so visitors never see error details.
const SHOW_ERROR_DETAILS = true;
