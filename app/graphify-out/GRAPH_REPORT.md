# Graph Report - app  (2026-12-17)

## Corpus Check
- 125 files · ~20,456 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 827 nodes · 1712 edges · 53 communities (16 shown, 37 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 36 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `83af93de`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- Illuminate\Http\RedirectResponse
- AppServiceProvider.php
- AudienceController.php
- Illuminate\Foundation\Http\FormRequest
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- DispatchWelcomeStep.php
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
- SmtpAdapter.php
- Illuminate\Http\Request
- Illuminate\Support\Facades\DB
- WorkspacesController.php
- HorizonServiceProvider.php
- MessageHistoryController.php
- Exception
- InvitationSignupController.php
- CampaignEditorController.php
- User
- CampaignThumbnailController.php
- AudienceController
- WorkspaceUsersController.php
- Workspace
- EditorAssetController.php
- ConfirmPasswordController
- LoginController
- VerificationController
- SubscriptionController.php
- ResetPasswordController
- RegisterController.php
- ForgotPasswordController
- CampaignReviewController
- .update
- TrustProxies.php
- Controller
- Resources/Workspace.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
2. `Workspace` - 47 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `AudienceController` - 16 edges
7. `OutreachController` - 16 edges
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
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (53 total, 37 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.07
Nodes (10): ProfileController, CampaignWorkbenchController, {closure#1}(), CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+2 more)

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.05
Nodes (11): {closure#1}(), DispatchSubscribedMessage, AppServiceProvider, {closure#1}(), {closure#3}(), AudienceServiceProvider, BroadcastServiceProvider, {closure#1}() (+3 more)

### Community 6 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (8): ApiTokenController, ChangePasswordController, ApiTokenStoreRequest, ChangePasswordRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceUpdateRequest, ApiTokenRepository

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.08
Nodes (8): WorkspaceTemplateController, ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (15): NotificationController, {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}() (+7 more)

### Community 11 - "Invitation"
Cohesion: 0.20
Nodes (4): WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, SendInvitation

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "Illuminate\Http\Request"
Cohesion: 0.17
Nodes (4): AnalyticsRecordsController, InvitationSignupController, WorkflowStatusController, SwitchWorkspaceController

### Community 27 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (12): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, ReplyState, SequenceSchedule, MessageRateComparison (+4 more)

### Community 28 - "WorkspacesController.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), WorkspacesController, WorkspaceStoreRequest, WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 33 - "InvitationSignupController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), PendingInvitationController, AcceptInvitation

### Community 34 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 46 - "RegisterController.php"
Cohesion: 0.08
Nodes (7): RegisterController, OutreachWebhookController, {closure#1}(), WorkspaceInvitationStoreRequest, WebhookSignature, ValidInvitation, ChecksInvitations

## Knowledge Gaps
- **37 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `Illuminate\Http\RedirectResponse`, `Illuminate\Foundation\Http\FormRequest`, `EnrollRecipients.php`, `Invitation`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\DB`, `WorkspacesController.php`, `Illuminate\Support\Facades\DB`, `Exception`, `InvitationSignupController.php`, `CampaignEditorController.php`, `CampaignThumbnailController.php`, `AudienceController`, `WorkspaceUsersController.php`, `EditorAssetController.php`, `ConfirmPasswordController`, `LoginController`, `VerificationController`, `ResetPasswordController`, `RegisterController.php`, `ForgotPasswordController`, `CampaignReviewController`, `.update`?**
  _High betweenness centrality (0.096) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07928118393234672 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Exception`, `Illuminate\Contracts\View\View`, `User`, `InvitationSignupController.php`, `Illuminate\Foundation\Http\FormRequest`, `InstallApplication`, `Models/Workspace.php`, `WorkspaceUsersController.php`, `Invitation`, `RegisterController.php`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\DB`, `WorkspacesController.php`?**
  _High betweenness centrality (0.094) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05673758865248227 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Exception`, `InvitationSignupController.php`, `AppServiceProvider.php`, `WorkspaceUsersController.php`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Illuminate\Foundation\Http\FormRequest`, `Invitation`, `RegisterController.php`, `WorkspacesController.php`, `HorizonServiceProvider.php`?**
  _High betweenness centrality (0.080) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.07149758454106281 - nodes in this community are weakly interconnected._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05084745762711865 - nodes in this community are weakly interconnected._