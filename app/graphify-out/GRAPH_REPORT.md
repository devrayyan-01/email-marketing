# Graph Report - app  (2026-12-21)

## Corpus Check
- 148 files · ~26,043 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 996 nodes · 2104 edges · 62 communities (22 shown, 40 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 40 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `504f562f`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- AppServiceProvider.php
- Setup.php
- PublishWorkspaceActivity.php
- Illuminate\Contracts\View\View
- Illuminate\Database\Eloquent\Builder
- CampaignThumbnailController.php
- WorkspacesRepository
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- .handle
- SubscriberCountryController.php
- RouteServiceProvider
- Kernel
- DispatchOutreachFollowups.php
- Sendportal\Base\Models\Subscriber
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- Illuminate\Http\Request
- AudienceController.php
- SequenceSchedule
- Sendportal\Base\Models\Campaign
- Illuminate\Foundation\Http\FormRequest
- User
- AppServiceProvider.php
- ReconcileSmtpHandoffs.php
- Workspace
- WorkspaceActivityController.php
- InstallApplication.php
- LeadApiController.php
- Controller
- Workspace
- Sendportal\Base\Models\Message
- DispatchWelcomeStep.php
- CountryImportController.php
- DnsReadiness
- OutreachWebhookController.php
- SmtpAdapter
- RegisterController.php
- .resolveMessage
- Exception
- SignupAttribution.php
- Handler
- InvitationSignupController.php
- Resources/Workspace.php
- HorizonServiceProvider.php
- WorkspaceAnalytics.php
- HasSendportalMigrationHandlers
- Carbon\CarbonImmutable
- OneClickController.php
- SendInvitation.php
- SafeContent.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
2. `Workspace` - 48 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `OutreachController` - 18 edges
7. `AudienceController` - 16 edges
8. `DeliveryPolicy` - 14 edges
9. `NotificationFeed` - 13 edges
10. `HasWorkspaces` - 13 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Providers/HorizonServiceProvider.php → app/Models/User.php
- `InstallApplication` --mixes_in--> `HasSendportalCommandUtilities`  [EXTRACTED]
  app/Console/Commands/InstallApplication.php → app/Traits/HasSendportalCommandUtilities.php
- `InstallApplication` --mixes_in--> `HasSendportalMigrationHandlers`  [EXTRACTED]
  app/Console/Commands/InstallApplication.php → app/Traits/HasSendportalMigrationHandlers.php
- `UpgradeApplication` --mixes_in--> `HasSendportalMigrationHandlers`  [EXTRACTED]
  app/Console/Commands/UpgradeApplication.php → app/Traits/HasSendportalMigrationHandlers.php
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (62 total, 40 thin omitted)

### Community 0 - "AppServiceProvider.php"
Cohesion: 0.12
Nodes (3): AppServiceProvider, {closure#1}(), {closure#7}()

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 3 - "Illuminate\Contracts\View\View"
Cohesion: 0.08
Nodes (7): ProfileController, CampaignWorkbenchController, {closure#1}(), WorkspaceTemplateController, CampaignWorkbench, TablePageSize, TableViews

### Community 4 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.09
Nodes (11): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest, CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, {closure#1}() (+3 more)

### Community 6 - "WorkspacesRepository"
Cohesion: 0.14
Nodes (5): {closure#1}(), WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (15): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+7 more)

### Community 12 - "SubscriberCountryController.php"
Cohesion: 0.10
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 15 - "DispatchOutreachFollowups.php"
Cohesion: 0.16
Nodes (3): DispatchOutreachFollowups, ImportPermissions, ReplyState

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.21
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 25 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (17): AnalyticsRecordsController, AudienceController, InvitationSignupController, DeliveryModeController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController (+9 more)

### Community 28 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.06
Nodes (9): CampaignEditorController, {closure#2}(), AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider, AudienceCampaignDispatchService, CampaignApprovalGate (+1 more)

### Community 29 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.06
Nodes (10): ApiTokenController, ChangePasswordController, WorkspacesController, ApiTokenStoreRequest, ChangePasswordRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest (+2 more)

### Community 32 - "AppServiceProvider.php"
Cohesion: 0.13
Nodes (4): ManageDelivery, DeliveryPolicy, WorkspaceMailFactory, {closure#6}()

### Community 33 - "ReconcileSmtpHandoffs.php"
Cohesion: 0.19
Nodes (6): {closure#1}(), {closure#2}(), ReconcileSmtpHandoffs, {closure#1}(), MessageReference, SmtpHandoff

### Community 35 - "WorkspaceActivityController.php"
Cohesion: 0.23
Nodes (4): {closure#2}(), WorkspaceActivityController, WorkspaceActivity, WorkspaceAnalytics

### Community 37 - "LeadApiController.php"
Cohesion: 0.13
Nodes (7): {closure#8}(), {closure#1}(), {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource, LeadRepository

### Community 38 - "Controller"
Cohesion: 0.06
Nodes (10): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, EditorAssetController, RecordSelectionController (+2 more)

### Community 40 - "Sendportal\Base\Models\Message"
Cohesion: 0.23
Nodes (3): {closure#1}(), DispatchSubscribedMessage, Permission

### Community 43 - "DnsReadiness"
Cohesion: 0.31
Nodes (3): DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), PendingInvitationController, Invitation, AcceptInvitation

## Knowledge Gaps
- **40 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `Setup.php`, `Workspace`, `Illuminate\Contracts\View\View`, `InstallApplication.php`, `WorkspaceActivityController.php`, `WorkspacesRepository`, `Controller`, `Models/Workspace.php`, `.handle`, `SubscriberCountryController.php`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`, `Illuminate\Http\Request`, `SendInvitation.php`, `Illuminate\Foundation\Http\FormRequest`, `User`?**
  _High betweenness centrality (0.078) - this node is a cross-community bridge._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.11764705882352941 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `WorkspaceActivityController.php`, `CampaignThumbnailController.php`, `CountryImportController.php`, `EnrollRecipients.php`, `OutreachWebhookController.php`, `.handle`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`, `Illuminate\Http\Request`, `Sendportal\Base\Models\Campaign`, `Illuminate\Foundation\Http\FormRequest`?**
  _High betweenness centrality (0.077) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05152394775036284 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `AppServiceProvider.php`, `Setup.php`, `InstallApplication.php`, `Controller`, `Workspace`, `Models/Workspace.php`, `WorkspacesRepository`, `.handle`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`, `HorizonServiceProvider.php`, `SendInvitation.php`?**
  _High betweenness centrality (0.066) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.07777777777777778 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.0915915915915916 - nodes in this community are weakly interconnected._