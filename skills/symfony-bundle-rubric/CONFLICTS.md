# Conflits tranchés par le débat

### Service definition format: PHP vs XML vs YAML

**Décision** : PHP ContainerConfigurator DSL (config/*.php) is MANDATORY; XML/YAML service files are forbidden for a new bundle. XSD support is only relevant if you additionally accept user-facing XML SEMANTIC config (MAY), in which case the schema must be tested against the TreeBuilder to avoid drift.

_Raison_ : Unanimous across all DI/architecture/idioms lenses and confirmed on disk: every 5/5 DI bundle (DoctrineBundle, maker, EasyAdmin, api-platform, Lexik, scheb) uses PHP for IDE navigation, type safety and static-analysis visibility. XML/YAML service files are an explicit laggard signal (JMS, NelmioCors). No countervailing benefit for greenfield code.

### Bundle base class: AbstractBundle vs classic Bundle+Extension+Configuration

**Décision** : Default to AbstractBundle with inline configure()/loadExtension() (SHOULD). Permit a final classic Bundle ONLY when registering Symfony Security authenticator/user-provider/firewall-listener factories or when fine-grained PassConfig ordering is required, and document the reason in a class comment.

_Raison_ : maker-bundle is the lone top-scorer on AbstractBundle (verified: `class MakerBundle extends AbstractBundle`) and every other bundle uses the legacy triad — but adoption is genuinely thin (1 of 15) and security-factory bundles (Lexik, scheb) legitimately need Bundle::build(). Kept SHOULD-with-escape-hatch rather than MUST, honoring the tension the idioms expert flagged as 'genuinely thin', while still steering greenfield bundles to the modern API.

### Sealing the bundle class: `final` keyword vs `/** @final */` docblock

**Décision** : Either is acceptable. Seal with the `final` keyword by preference; accept `/** @final */` when a transitional BC concern forbids the keyword.

_Raison_ : Corrected after the critique and verified on disk: maker is `class MakerBundle extends AbstractBundle` with NO final keyword and DoctrineBundle uses `/** @final */`, so a keyword-only MUST contradicted both cited exemplars. The architecture expert explicitly allows the docblock form as a transitional alternative. The binding requirement is that the class is sealed AND business-logic-free, by whichever mechanism.

### Static analyser: PHPStan vs Psalm

**Décision** : PHPStan (level 6 min / 8 target, with phpstan-symfony, strict-rules, deprecation-rules, phpunit) is the default MUST. Psalm at errorLevel 1-2 with no baseline is an acceptable MAY alternative if it is the gated CI analyser.

_Raison_ : PHPStan dominates the corpus (DoctrineBundle, api-platform, EasyAdmin, NelmioCors, DoctrineMigrations, Stof, maker); only scheb/2fa uses Psalm (verified: psalm.xml errorLevel=2 with deprecated categories downgraded to info). The richer phpstan-symfony container integration makes PHPStan the safer default; either way the level and CI-gating are non-negotiable, and a stub config never run in CI (Lexik) is the real failure.

### Exact PHPStan level: 6 vs 8 vs max

**Décision** : Level 6 MINIMUM, level 8 the greenfield TARGET, level max the aspiration, with a clean (absent) baseline.

_Raison_ : Recalibrated from the prior level-8-minimum MUST after verification: api-platform (core), EasyAdmin and maker all run level 6 (confirmed on disk); DoctrineBundle, NelmioCors and KnpPaginator run level 8. Mandating level 8 as the floor contradicted 3 of the 5 top bundles and undermined the 'evidenced' claim. Level 6 is the evidenced floor; a no-type-debt greenfield bundle should reach for 8.

### Extension-point registration: PHP 8 attributes + autoconfiguration vs YAML/XML service tags

**Décision** : PHP 8 attributes plus registerForAutoconfiguration()/registerAttributeForAutoconfiguration() are MANDATORY; users must never hand-write service tags. Domain config (uploadable fields, resources) uses attributes with named arguments, not annotations or YAML/XML mapping.

_Raison_ : DoctrineBundle, api-platform (18+ attributes), KnpMenu, maker, Vich, EasyAdmin all deliver zero-config DX this way; NelmioCors and KnpPaginator are explicitly penalised for forcing manual tagging. Annotations are a removed/legacy mechanism.

### Repository structure: monorepo (split sub-packages) vs single package

**Décision** : Single flat package is the default. Adopt a monorepo with replace + automated gitsplit + a replace-sync CI test (monorepo-replace-sync rule) ONLY when the bundle has genuinely separable optional capabilities a consumer would install independently (SHOULD, conditional).

_Raison_ : scheb/2fa and api-platform demonstrate monorepo value for multi-feature products with ComposerJsonTest / pmu check-dependencies guarding coupling, but it adds substantial release/CI machinery. For a typical new bundle it is over-engineering; the packaging expert scopes replace/monorepo guidance to split repos only and recommends a flat composer.json otherwise.

### minimum-stability:dev with vs without prefer-stable

**Décision** : Leave minimum-stability UNSET (defaults to stable). If a require-dev dependency forces dev, set minimum-stability:dev AND prefer-stable:true together — never the former alone. Control dev-stability inside CI.

_Raison_ : Cited identically by the packaging, security and idioms experts: DoctrineBundle and maker set minimum-stability:dev without prefer-stable, a documented footgun pushing unaudited dev transitive deps onto consumers. Control dev stability inside CI (KnpPaginator/KnpMenu pattern), keeping the published composer.json stable.

### PHP/Symfony floor: PHP 8.1 vs 8.2 vs 8.4; Symfony range and PHP 8.5

**Décision** : PHP floor >=8.2; Symfony ^6.4 || ^7.0 || ^8.0. CI matrix runs 8.2/8.3/8.4 now and adds 8.5 as it stabilizes. Do not adopt DoctrineBundle's ^8.4 floor or maker's >=8.1.

_Raison_ : 8.2 is the modern community baseline (EasyAdmin, api-platform, Lexik, NelmioApiDoc — all >=8.2). The Symfony range is updated to include ^8.0 because, verified on disk, DoctrineBundle and EasyAdmin already ship `^6.4 || ^7.0 || ^8.0` — the prior 'add ^8.0 once it exists' lagged the corpus. 8.4-only (DoctrineBundle) needlessly shrinks the audience; 8.1 (maker) forgoes 8.2 features; PHP 8.5 is a CI axis, not yet a safe floor.

### Semantic config: TreeBuilder vs fluent immutable PHP DSL (no TreeBuilder)

**Décision** : Ship a TreeBuilder with defaults/info/validation for GLOBAL bundle configuration (default). A fluent immutable PHP DSL with no TreeBuilder (EasyAdmin model) is a legitimate MAY alternative ONLY for per-resource (not global) configuration consumed in user code.

_Raison_ : EasyAdmin (score 5) deliberately ships no TreeBuilder, exposing Config/* fluent classes — refactoring-safe and IDE-friendly for per-resource config. But for global bundle settings the TreeBuilder's zero-config defaults, ->info() reference generation and compile-time validation are the dominant DX/security pattern. The choice is dictated by whether config is global or per-resource.

### Deprecation mechanism: which machine-readable contract

**Décision** : trigger_deprecation() from symfony/deprecation-contracts (a hard require) OR Doctrine\Deprecations\Deprecation::trigger() from doctrine/deprecations (for Doctrine-ecosystem bundles) is MANDATORY for runtime deprecations, with ->deprecate() on services and ->setDeprecated() on config nodes. @trigger_error(E_USER_DEPRECATED) and docblock-only @deprecated are forbidden. Native #[\Deprecated] is additionally acceptable on PHP 8.4+-only code paths.

_Raison_ : Corrected after the critique and verified on disk: DoctrineBundle (a cited evidence bundle) requires doctrine/deprecations ^1.0, NOT symfony/deprecation-contracts, so hard-requiring the Symfony package failed on the evidence. Both packages emit machine-readable notices that surface in the profiler and the fail-on-deprecation CI gate; the real antipattern is @trigger_error / docblock-only @deprecated (NelmioCors, KnpPaginator, JMS). Eight corpus bundles require symfony/deprecation-contracts; DoctrineBundle uses the Doctrine equivalent — both are accepted.

### PHPUnit version floor and the phpunit-bridge

**Décision** : Accept phpunit/phpunit ^10.5 || ^11.5 || ^12, OR a dependency on symfony/phpunit-bridge when the bridge's deprecation grouping is needed. Never below 10.

_Raison_ : Relaxed from the prior '^11.5 || ^12 (never below 10.5)' after verification: the testing expert's own MUST permits ^10.5, and EasyAdmin (a cited exemplar) ships ONLY symfony/phpunit-bridge with no direct phpunit floor. Hard-requiring 11.5 over-narrowed and would have excluded a 5-rated bundle. The binding requirements are the modern <source>/<coverage> blocks and attribute metadata, not a specific floor.

### Coverage/baseline philosophy: suppress vs fail-clean

**Décision** : Greenfield bundle ships ZERO suppression: no PHPStan baseline, failOnDeprecation with max[self]=0, and any unavoidable suppression is a scoped inline @phpstan-ignore/#[IgnoreDeprecations] with a comment. reportUnmatchedIgnoredErrors stays at its true default.

_Raison_ : DoctrineMigrations/NelmioCors/Stof/EasyAdmin prove zero-suppression is achievable; KnpPaginator's baseline is faulted for hiding real nullable bugs and EasyAdmin for reportUnmatchedIgnoredErrors:false letting ignores rot. A new bundle has no legacy errors to bury, so a baseline would only mask future regressions.

### Mutation-testing evidence: claimed vs actual

**Décision** : Keep mutation testing as a SHOULD differentiator with NO evidence_bundles attached, framed explicitly as a corpus-beating practice.

_Raison_ : The prior draft listed DoctrineBundle/EasyAdmin/api-platform/Liip as mutation-testing evidence; verified on disk that ZERO corpus bundles ship infection, directly inverting the truth its own rationale stated. The fabricated evidence is removed and the rule is now honestly evidence-empty — the entire point is that adopting Infection is how a new bundle exceeds, not matches, the references.

