#!/bin/sh
# Double-click entry point for Finder; keeps the window open so messages can be read.
sh "$(dirname -- "$0")/install.sh"
status=$?
printf '\nStiskněte Enter pro zavření okna.'
read -r _
exit $status
