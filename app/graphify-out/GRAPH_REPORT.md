# Graph Report - app  (2026-12-12)

## Corpus Check
- 119 files · ~17,794 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 754 nodes · 1531 edges · 62 communities (19 shown, 43 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 32 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `13153e3f`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- DispatchWelcomeStep.php
- AppServiceProvider.php
- WorkspaceInvitationStoreRequest
- Invitation
- InstallApplication
- Illuminate\Support\ServiceProvider
- Closure
- EnrollRecipients.php
- Illuminate\View\View
- HorizonServiceProvider.php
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
- Illuminate\Http\Request
- SendInvitation.php
- CampaignWorkbench.php
- Exception
- Workspace
- Illuminate\Http\RedirectResponse
- WorkspacesController
- Resources/Workspace.php
- PublishWorkspaceActivity.php
- User
- CountryImportController.php
- CampaignThumbnailController.php
- Controller
- Models/Workspace.php
- ChangePasswordController.php
- Illuminate\Foundation\Http\FormRequest
- RegisterController.php
- CampaignEditorController.php
- Workspace
- WorkspaceAnalytics.php
- ChecksInvitations
- InvitationSignupController.php
- Sendportal\Base\Models\Campaign
- .request
- WorkspaceUsersController.php
- .forRequest
- ConfirmPasswordController
- VerificationController
- ResetPasswordController
- TrustProxies.php
- CampaignReviewController
- EditorAssetController
- .update
- RecordSelectionController.php
- PendingInvitationController.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 50 edges
2. `Workspace` - 47 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `AudienceController` - 13 edges
7. `HasWorkspaces` - 13 edges
8. `OutreachController` - 12 edges
9. `Setup` - 12 edges
10. `LeadGeography` - 11 edges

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

## Communities (62 total, 43 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.11
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.09
Nodes (7): ApiTokenController, LoginController, ProfileController, CampaignWorkbenchController, ApiTokenStoreRequest, ProfileUpdateRequest, ApiTokenRepository

### Community 3 - "DispatchWelcomeStep.php"
Cohesion: 0.13
Nodes (5): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.08
Nodes (6): {closure#1}(), {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, {closure#1}()

### Community 6 - "Invitation"
Cohesion: 0.26
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.16
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, AudienceCampaignDispatchService

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.13
Nodes (9): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.10
Nodes (8): OutreachWebhookController, WebhookSignature, CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), MessageRateComparison

### Community 30 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.17
Nodes (3): OutreachController, SwitchWorkspaceController, EnrollRecipients

### Community 31 - "WorkspacesController"
Cohesion: 0.18
Nodes (4): {closure#1}(), WorkspacesController, {closure#1}(), CreateWorkspace

### Community 41 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.25
Nodes (3): CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 43 - "CampaignEditorController.php"
Cohesion: 0.31
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 45 - "WorkspaceAnalytics.php"
Cohesion: 0.29
Nodes (4): {closure#2}(), {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 47 - "InvitationSignupController.php"
Cohesion: 0.31
Nodes (3): {closure#1}(), InvitationSignupController, AcceptInvitation

### Community 49 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.36
Nodes (3): {closure#1}(), EditorServiceProvider, CampaignApprovalGate

## Knowledge Gaps
- **43 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Illuminate\Contracts\View\View`, `WorkspaceInvitationStoreRequest`, `Invitation`, `InstallApplication`, `SendInvitation.php`, `Exception`, `Workspace`, `Illuminate\Http\RedirectResponse`, `WorkspacesController`, `PublishWorkspaceActivity.php`, `User`, `Models/Workspace.php`, `ChangePasswordController.php`, `Illuminate\Foundation\Http\FormRequest`, `RegisterController.php`, `InvitationSignupController.php`, `WorkspaceUsersController.php`, `.forRequest`?**
  _High betweenness centrality (0.104) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10588235294117647 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `Invitation`, `EnrollRecipients.php`, `Illuminate\View\View`, `Illuminate\Http\Request`, `CampaignWorkbench.php`, `Exception`, `Illuminate\Http\RedirectResponse`, `WorkspacesController`, `CountryImportController.php`, `CampaignThumbnailController.php`, `ChangePasswordController.php`, `Illuminate\Foundation\Http\FormRequest`, `RegisterController.php`, `CampaignEditorController.php`, `Workspace`, `InvitationSignupController.php`, `Illuminate\Support\Facades\DB`, `WorkspaceUsersController.php`, `ConfirmPasswordController`, `VerificationController`, `ResetPasswordController`, `CampaignReviewController`, `EditorAssetController`, `.update`, `RecordSelectionController.php`, `PendingInvitationController.php`?**
  _High betweenness centrality (0.103) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05673758865248227 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `AppServiceProvider.php`, `Invitation`, `InstallApplication`, `Models/Workspace.php`, `ChangePasswordController.php`, `RegisterController.php`, `HorizonServiceProvider.php`, `InvitationSignupController.php`, `WorkspaceUsersController.php`, `.forRequest`, `SendInvitation.php`, `Exception`, `Workspace`, `WorkspacesController`?**
  _High betweenness centrality (0.091) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.08912655971479501 - nodes in this community are weakly interconnected._
- **Should `DispatchWelcomeStep.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12648221343873517 - nodes in this community are weakly interconnected._