#!/bin/sh
# Practical Developer Academy – instalace na Linuxu: sh installer/linux/install.sh
pda_installer_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd) || exit 1
. "$pda_installer_dir/../common/bootstrap.sh"
