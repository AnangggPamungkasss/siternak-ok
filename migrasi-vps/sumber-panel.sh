#!/usr/bin/env bash
set -euo pipefail
[[ $(hostname) == VM-42-60-ubuntu ]] || exit 1
dir=/root/panel-migrasi
commit=2b2b333844a78f2ddda07cdb99dae2a61ceea733
src=https://github.com/usmannasir/cyberpanel.git
mirror=https://gitee.com/qtwrk/cyberpanel.git
if [[ ${1:-check} == check ]]; then
    test "$(git ls-remote "$src" refs/heads/v3.0.22 | cut -f1)" = "$commit"
    systemctl is-active panel-migrasi
    exit 0
fi
[[ $1 == prepare && $EUID == 0 ]] || exit 1
export HOME=/root
umask 077
cd "$dir"
repo="$dir/release-3.0.22.git"
key="url.file://$repo.insteadOf"
verify_stage() {
    systemctl is-active --quiet panel-migrasi
    [[ $(cat target-version) == 3.0.22 && ! -e /usr/local/cyberpanel && ! -e /usr/local/CyberCP ]]
}
verify_stage
if [[ ! -d $repo ]]; then
    git clone -q --bare --depth=1 --single-branch --branch v3.0.22 "$src" "$repo"
fi
test "$(git -C "$repo" rev-parse HEAD)" = "$commit"
git -C "$repo" fsck --no-dangling
test "$(git -c "$key=$mirror" ls-remote "$mirror" HEAD | cut -f1)" = "$commit"
verify_stage
[[ $(git ls-remote --get-url "$mirror") == "$mirror" ]]
cat > "$dir/pulihkan-sumber.sh" <<'END'
#!/bin/bash
export HOME=/root
key=url.file:///root/panel-migrasi/release-3.0.22.git.insteadOf
mirror=https://gitee.com/qtwrk/cyberpanel.git
for i in {1..180}; do
    sleep 10
    if [[ -e /usr/local/cyberpanel ]] || ! systemctl is-active --quiet panel-migrasi; then break; fi
done
git config --global --fixed-value --unset-all "$key" "$mirror" || true
END
systemd-run --unit=panel-sumber-sementara --property=Type=exec /bin/bash "$dir/pulihkan-sumber.sh"
git config --global --add "$key" "$mirror"
test "$(git ls-remote --get-url "$mirror")" = "file://$repo"
echo "Sumber resmi terverifikasi. Menunggu percobaan Git berikutnya."
