#!/bin/bash
# Linux/Unix shell script to run scheduled backups
# Add this to crontab: 0 * * * * /path/to/run_backups.sh

cd /path/to/application-backup
php api/controller/run_scheduled_backups.php

