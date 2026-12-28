# Runs the macOS instructions of lessons 00.03 to 00.05 on a throwaway machine (CI) and checks the result.
set -eu
lesson=courses/web-development/setup/setup-003
steps=$(mktemp)
awk '/^```sh/{on=1;next} /^```/{on=0} on' "$lesson/variants/macos.md" > "$steps"
# Everything but the final "stop", which runs after the checks.
sed '/^brew services stop/d' "$steps" > "$steps.run"
sh -eux "$steps.run"
cp "$lesson/starter/index.php" "$(brew --prefix)/var/www/vizitka/"
sleep 5
curl -fsS http://127.0.0.1:8008/vizitka/ | grep "PHP 8\."
netstat -an -p tcp | grep LISTEN | grep '[.:]8008 ' | grep -v '127\.0\.0\.1' && exit 1
for id in setup-004 setup-005; do
    awk '/^```sh/{on=1;next} /^```/{on=0} on' "courses/web-development/setup/$id/variants/macos.md" > "$steps"
    sh -eux "$steps"
done
echo '<?php echo "dilna ", PHP_VERSION;' > "$(brew --prefix)/var/dilna/index.php"
sleep 5
curl -fsS http://127.0.0.1:8008/ | grep "dilna 8\."
brew services stop httpd
echo ok
