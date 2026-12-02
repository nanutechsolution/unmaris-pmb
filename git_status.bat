@echo off
cd C:\UNMARIS\unmaris-pmb
git status --porcelain > git_status.txt 2>&1
git log --oneline -5 > git_log.txt 2>&1
git diff --stat > git_diff.txt 2>&1
echo "Done"