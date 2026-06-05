#!/usr/bin/env bash
#
# demo.sh — presenter harness for the "six testing lenses" pricing-engine talk.
#
# IMPORTANT: keep this file UNTRACKED. It must survive `git checkout` of the
# historical commits; a committed script would disappear when you jump to step 1.
#
#   ./demo.sh map                      step -> commit map + where HEAD is
#   ./demo.sh diff  N [stat|code|tests]  what step N changed (no checkout needed)
#   ./demo.sh goto  N                  check out a step (1..6 | naive | green | home)
#   ./demo.sh run   N                  check out + run step N's lens
#   ./demo.sh red   N                  show the FINDING   (N = 3,4,5,6)
#   ./demo.sh fix   N                  show the GREEN fix  (N = 3,4,5,6)
#   ./demo.sh home                     return to the main branch
#
# N may be a number (4) or a name (step4 / naive / green).
# NOTE: red/fix discard uncommitted tracked changes (demo scaffolding only).

set -uo pipefail
cd "$(dirname "$0")"

# ---- pretty output ----------------------------------------------------------
if [ -t 1 ]; then
  b=$(tput bold); g=$(tput setaf 2); y=$(tput setaf 3); c=$(tput setaf 6); x=$(tput sgr0)
else
  b=""; g=""; y=""; c=""; x=""
fi
banner(){ printf "\n${b}${c}== %s ==${x}\n\n" "$*"; }
note(){ printf "${y}>> %s${x}\n" "$*"; }
sh_run(){ printf "${b}\$ %s${x}\n" "$*"; eval "$*"; }

# ---- step -> commit map (this repo's history) -------------------------------
commit_for(){
  case "$1" in
    naive) echo 15db204 ;; step1) echo 2b9afa6 ;; step2) echo a6e2a7f ;;
    step3) echo 90d27e2 ;; step4) echo 9d450a0 ;; step5) echo 733770a ;;
    step6) echo 36c38ab ;; green) echo d1d735d ;; *) echo "" ;;
  esac
}
pred_for(){
  case "$1" in
    step1) echo naive ;; step2) echo step1 ;; step3) echo step2 ;;
    step4) echo step3 ;; step5) echo step4 ;; step6) echo step5 ;;
    green) echo step6 ;; *) echo "" ;;
  esac
}
norm(){ case "$1" in [1-6]) echo "step$1" ;; *) echo "$1" ;; esac; }

ENGINE=app/Pricing/PricingEngine.php
TESTS=tests/Unit/PricingEngineTest.php

ensure_tags(){
  for s in naive step1 step2 step3 step4 step5 step6 green; do
    git tag -f "$s" "$(commit_for "$s")" >/dev/null 2>&1
  done
}
clean(){ git checkout -- "$ENGINE" "$TESTS" 2>/dev/null || true; }   # undo red/fix scaffolding only
# These files are committed on main but absent from the step commits, so a
# checkout would delete them. Re-materialise them (untracked) after every jump;
# the running shell already holds an open fd, so the in-flight command is safe.
keep(){
  for f in demo.sh DEMO.md; do [ -e "$f" ] || git show "main:$f" >"$f" 2>/dev/null || true; done
  [ -e demo.sh ] && chmod +x demo.sh 2>/dev/null || true
}
at(){ clean; git -c advice.detachedHead=false checkout "$1" >/dev/null 2>&1; keep; }

# ---- commands ---------------------------------------------------------------
cmd_map(){
  banner "the story - one commit per step"
  printf "  %-6s %s  %s\n" naive "$(commit_for naive)" "naive engine + tooling"
  printf "  %-6s %s  %s\n" step1 "$(commit_for step1)" "1 Gherkin acceptance (Behat)"
  printf "  %-6s %s  %s\n" step2 "$(commit_for step2)" "2 unit tests (Pest, thin)"
  printf "  %-6s %s  %s\n" step3 "$(commit_for step3)" "3 CRAP  12.93 -> 3"
  printf "  %-6s %s  %s\n" step4 "$(commit_for step4)" "4 property (Eris) -> clamp"
  printf "  %-6s %s  %s\n" step5 "$(commit_for step5)" "5 mutation 76 -> 94 percent"
  printf "  %-6s %s  %s\n" step6 "$(commit_for step6)" "6 DRY -> 100 percent MSI"
  printf "  %-6s %s  %s\n" green "$(commit_for green)" "green gate (test:all)"
  printf "\n  ${b}HEAD${x} -> %s\n" "$(git describe --tags --always 2>/dev/null)"
}

cmd_diff(){
  local s; s=$(norm "${1:-}"); local p; p=$(pred_for "$s")
  [ -z "$p" ] && { echo "usage: ./demo.sh diff <1..6|green> [stat|code|tests]"; return 1; }
  case "${2:-}" in
    stat)  banner "$s - summary";       sh_run "git --no-pager diff --stat $p $s" ;;
    code)  banner "$s - code changes";  sh_run "git diff $p $s -- app" ;;
    tests) banner "$s - spec/test changes"; sh_run "git diff $p $s -- tests features" ;;
    *)     banner "$s - full diff ($p..$s)"; sh_run "git diff $p $s" ;;
  esac
}

cmd_goto(){
  local a; a=$(norm "${1:-}")
  [ "$a" = "home" ] && { cmd_home; return; }
  local cmt; cmt=$(commit_for "$a")
  [ -z "$cmt" ] && { echo "unknown step: ${1:-}"; return 1; }
  at "$a"; banner "checked out $a ($cmt)"; git --no-pager log -1 --oneline
}

cmd_home(){ git checkout -f main >/dev/null 2>&1; banner "back on main"; git --no-pager log -1 --oneline; }

cmd_run(){
  local s; s=$(norm "${1:-}")
  case "$s" in
    step1) at step1; banner "1 Gherkin acceptance"; sh_run "tools/behat/vendor/bin/behat" ;;
    step2) at step2; banner "2 Unit tests";         sh_run "php artisan test --compact" ;;
    step3) at step3; banner "3 CRAP gate";          sh_run "composer test:crap" ;;
    step4) at step4; banner "4 Property tests";     sh_run "vendor/bin/pest --filter=Property" ;;
    step5) at step5; banner "5 Mutation";           sh_run "composer test:mutate" ;;
    step6) at step6; banner "6 DRY (phpcpd)";       sh_run "composer test:dry" ;;
    green) at green; banner "green gate - all six"; sh_run "composer test:all" ;;
    *) echo "usage: ./demo.sh run <1..6|green>" ;;
  esac
}

cmd_red(){
  local s; s=$(norm "${1:-}")
  case "$s" in
    step3)
      at step2
      banner "3 CRAP - BEFORE (gate fails)"
      note "priceFor is a 12-complexity monolith with only happy-path tests"
      sh_run "composer test:crap" || true ;;
    step4)
      at step4; git restore --source="$(commit_for step3)" -- "$ENGINE"
      banner "4 Property - BEFORE (no discount clamp)"
      note "Eris falsifies 'total >= 0' and shrinks to a minimal cart"
      sh_run "ERIS_SEED=1780675078206802 vendor/bin/pest --filter=Property" || true ;;
    step5)
      at step5
      git restore --source="$(commit_for step4)" -- "$TESTS"
      printf '\nmutates(App\\Pricing\\PricingEngine::class);\n' >> "$TESTS"
      banner "5 Mutation - BEFORE (boundary tests removed)"
      note "the tier & shipping boundary mutants survive (MSI drops to ~80%)"
      sh_run "composer test:mutate" || true ;;
    step6)
      at step5
      banner "6 DRY - BEFORE (duplicated percent block)"
      note "phpcpd run under php83; the abandoned 6.0.3 mis-tokenises on 8.4"
      sh_run "php83 tools/phpcpd.phar app/Pricing --min-lines=4 --min-tokens=12 2>/dev/null" || true ;;
    *) echo "usage: ./demo.sh red <3|4|5|6>" ;;
  esac
}

cmd_fix(){
  local s; s=$(norm "${1:-}")
  case "$s" in
    step3) at step3; banner "3 CRAP - AFTER (every method <= 5)";  sh_run "composer test:crap" ;;
    step4) at step4; banner "4 Property - AFTER (clamp added)";    sh_run "vendor/bin/pest --filter=Property" ;;
    step5)
      at step5; banner "5 Mutation - AFTER (boundary tests restored)"
      note "tier & shipping boundary mutants are now KILLED: MSI 76% -> 94%"
      sh_run "composer test:mutate" || true
      echo
      note "the 6 survivors left are ONE rounding line, copy-pasted 3x."
      note "DRY (step 6) collapses them so two tests reach 100%:  ./demo.sh fix 6" ;;
    step6)
      at step6; banner "6 DRY - AFTER (percentOff extracted)"
      sh_run "composer test:dry"
      note "and the duplication was hiding mutants - mutation is now 100%:"
      sh_run "composer test:mutate" ;;
    *) echo "usage: ./demo.sh fix <3|4|5|6>" ;;
  esac
}

usage(){
  cat <<EOF
${b}demo.sh${x} - six testing lenses, live

  ./demo.sh map                       step -> commit map, where HEAD is
  ./demo.sh diff N [stat|code|tests]   what step N changed (stays put)
  ./demo.sh goto N                     check out a step (1..6 | naive | green | home)
  ./demo.sh run  N                     check out + run step N's lens
  ./demo.sh red  N                     show the FINDING   (N = 3,4,5,6)
  ./demo.sh fix  N                     show the GREEN fix  (N = 3,4,5,6)
  ./demo.sh home                       back to main

Typical beat:   ./demo.sh red 4    (narrate)    ./demo.sh fix 4
Show a diff:     ./demo.sh diff 3 code     ./demo.sh diff 6 tests
EOF
}

ensure_tags
case "${1:-help}" in
  map) cmd_map ;;
  diff) shift; cmd_diff "$@" ;;
  goto) shift; cmd_goto "$@" ;;
  run)  shift; cmd_run "$@" ;;
  red)  shift; cmd_red "$@" ;;
  fix)  shift; cmd_fix "$@" ;;
  home) cmd_home ;;
  *) usage ;;
esac
