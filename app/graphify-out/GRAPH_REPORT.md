# Graph Report - app  (2026-12-17)

## Corpus Check
- 126 files · ~21,444 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 844 nodes · 1751 edges · 59 communities (20 shown, 39 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 38 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ec4ce889`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- Illuminate\Http\RedirectResponse
- AppServiceProvider.php
- AudienceController.php
- CreateWorkspace.php
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- SequenceSchedule
- RouteServiceProvider
- Kernel
- DnsReadiness
- EventServiceProvider.php
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- Illuminate\View\View
- Illuminate\Http\Request
- Carbon\CarbonImmutable
- Illuminate\Support\ServiceProvider
- HorizonServiceProvider.php
- Sendportal\Base\Models\Campaign
- Exception
- Invitation
- CampaignEditorController.php
- User
- CampaignThumbnailController.php
- AudienceController
- Controller
- Workspace
- OutreachWebhookController.php
- WorkspaceInvitationStoreRequest
- PublishWorkspaceActivity.php
- CampaignWorkbench.php
- RegisterController.php
- DispatchWelcomeStep.php
- DispatchOutreachFollowups.php
- Workspace
- TrustProxies.php
- Illuminate\View\View
- InvitationSignupController.php
- Resources/Workspace.php
- Illuminate\Support\Str
- AddWorkspaceMember
- WorkspacesRepository
- SendInvitation.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
2. `Workspace` - 47 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `OutreachController` - 17 edges
7. `AudienceController` - 16 edges
8. `NotificationFeed` - 13 edges
9. `HasWorkspaces` - 13 edges
10. `Setup` - 12 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Providers/HorizonServiceProvider.php → app/Models/User.php
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (59 total, 39 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.10
Nodes (7): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.06
Nodes (13): ApiTokenController, ProfileController, CampaignWorkbenchController, {closure#1}(), WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest (+5 more)

### Community 3 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.09
Nodes (8): CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, SubscriberCountryController, {closure#1}(), SubscriptionController

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (6): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, {closure#1}(), SignupAttribution

### Community 6 - "CreateWorkspace.php"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.11
Nodes (7): ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (14): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+6 more)

### Community 11 - "Invitation"
Cohesion: 0.20
Nodes (3): WorkspaceInvitationsController, OwnsCurrentWorkspace, SendInvitation

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 27 - "Carbon\CarbonImmutable"
Cohesion: 0.18
Nodes (5): {closure#2}(), MessageRateComparison, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 28 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.16
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, AudienceCampaignDispatchService

### Community 30 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.36
Nodes (3): {closure#1}(), EditorServiceProvider, CampaignApprovalGate

### Community 34 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 38 - "Controller"
Cohesion: 0.05
Nodes (11): ChangePasswordController, ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, RecordSelectionController (+3 more)

### Community 45 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 49 - "Workspace"
Cohesion: 0.25
Nodes (3): WorkspaceActivityController, SwitchWorkspaceController, Workspace

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.31
Nodes (3): {closure#1}(), InvitationSignupController, AcceptInvitation

## Knowledge Gaps
- **39 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Exception`, `Invitation`, `Illuminate\Contracts\View\View`, `CampaignEditorController.php`, `CampaignThumbnailController.php`, `AudienceController`, `Illuminate\Http\RedirectResponse`, `OutreachWebhookController.php`, `EnrollRecipients.php`, `Invitation`, `RegisterController.php`, `Workspace`, `Illuminate\View\View`, `InvitationSignupController.php`, `Illuminate\Support\Str`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.093) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10160427807486631 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Illuminate\Contracts\View\View`, `CreateWorkspace.php`, `InstallApplication`, `Models/Workspace.php`, `Invitation`, `Carbon\CarbonImmutable`, `Exception`, `Invitation`, `Controller`, `Workspace`, `WorkspaceInvitationStoreRequest`, `PublishWorkspaceActivity.php`, `RegisterController.php`, `InvitationSignupController.php`, `Illuminate\Support\Facades\Validator`, `AddWorkspaceMember`, `WorkspacesRepository`, `SendInvitation.php`?**
  _High betweenness centrality (0.091) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Exception`, `AppServiceProvider.php`, `Controller`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `CreateWorkspace.php`, `Invitation`, `RegisterController.php`, `InvitationSignupController.php`, `Illuminate\Support\Facades\Validator`, `AddWorkspaceMember`, `WorkspacesRepository`, `SendInvitation.php`, `HorizonServiceProvider.php`?**
  _High betweenness centrality (0.078) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.055523085914669784 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\RedirectResponse` be split into smaller, more focused modules?**
  _Cohesion score 0.08792270531400966 - nodes in this community are weakly interconnected._