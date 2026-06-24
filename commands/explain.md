---
description: Explain a rubric rule or a Symfony-bundle best-practice topic with rationale, the exact verification, and which reference bundles prove it.
argument-hint: "<rule-id | dimension | topic>  e.g. php-dsl-service-definitions | testing | AbstractBundle"
allowed-tools: Bash, Read, Grep
---

# Explain a best practice

Topic: **$ARGUMENTS**

## Steps

1. Look it up in the rubric:

   ```bash
   grep -nA6 -iE "$ARGUMENTS" "${CLAUDE_PLUGIN_ROOT}/skills/symfony-bundle-rubric/rubric.md" | head -60
   ```
   If `$ARGUMENTS` is a rule id, also pull the structured entry:
   ```bash
   php -r '$r=json_decode(file_get_contents($argv[1]),true); foreach($r["rules"] as $x){ if(stripos($x["id"],$argv[2])!==false||stripos($x["rule"],$argv[2])!==false){ echo json_encode($x, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES); echo "\n"; } }' "${CLAUDE_PLUGIN_ROOT}/skills/symfony-bundle-rubric/rubric.json" "$ARGUMENTS"
   ```

2. Explain, grounded in the rubric (do not invent):
   - **What** the rule requires (MUST/SHOULD/MAY) and **why** (the rationale).
   - **How it is verified** (the exact `verification` command) and how to satisfy it.
   - **Which reference bundles** demonstrate it (`evidence_bundles`), and which laggards are faulted.
   - For a *dimension* or a broad *topic*, summarise every related rule and any conflict the
     panel resolved (see `${CLAUDE_PLUGIN_ROOT}/skills/symfony-bundle-rubric/` — `CONFLICTS` notes).

3. If useful, show a minimal compliant code snippet (PHP service config, TreeBuilder node,
   compiler pass, test) consistent with the skeleton conventions.

Lean on the dimension skills (`bundle-dependency-injection`, `bundle-testing`, `bundle-ci-cd`,
`bundle-security`, `bundle-release`, `scaffolding-a-bundle`) for depth.
