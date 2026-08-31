set -eu
root="${1:-.}"
rm -f "$root/docs/audit/manyakplan-uygulama-denetimi-ve-eksik-plan.md"
rm -f "$root/docs/audit/manyakplan-uygulama-denetimi-ve-eksik-plan.diff"
rm -f "$root/docs/audit/VERIFICATION.txt"
rm -f "$root/docs/audit/ROLLBACK.sh"
printf '%s\n' 'ROLLBACK_RESULT=artifacts_removed'
