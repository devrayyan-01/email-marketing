# Graph Report - app  (2026-12-23)

## Corpus Check
- 167 files · ~31,903 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1163 nodes · 2479 edges · 82 communities (28 shown, 54 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 43 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `acedee56`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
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
- Invitation
- SubscriberCountryController.php
- RouteServiceProvider
- Illuminate\Foundation\Http\FormRequest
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
- Illuminate\Http\RedirectResponse
- Illuminate\View\View
- SequenceSchedule
- AudienceController
- User
- .request
- DeliveryPolicy
- Illuminate\Console\Command
- Workspace
- Illuminate\Http\Request
- LeadApiController.php
- Controller
- Workspace
- Sendportal\Base\Models\Message
- MailboxController.php
- CountryImportController.php
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- SendInvitation.php
- SignupAttribution.php
- AudienceTags
- InvitationSignupController.php
- Resources/Workspace.php
- HorizonServiceProvider.php
- TargetedDispatchController.php
- LeadRepository
- CampaignEditorController.php
- Carbon\CarbonImmutable
- LeadGeography
- ApiTokenController.php
- SmtpAdapter
- DnsReadiness
- NotificationController
- TrustProxies.php
- EditorAssetController
- .report
- CampaignReviewController.php
- CampaignEditorController
- MailboxController
- MessageHistoryController.php
- ProfileController.php
- DeliverabilityMonitor.php
- WorkspaceMailFactory.php
- SubscriptionController.php
- CampaignReviewController
- ConversationReplies
- DeliveryModeController.php
- .update

## God Nodes (most connected - your core abstractions)
1. `Controller` - 57 edges
2. `Workspace` - 48 edges
3. `User` - 37 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `OutreachController` - 18 edges
7. `AudienceController` - 16 edges
8. `ConversationController` - 15 edges
9. `DeliveryPolicy` - 15 edges
10. `AutomationController` - 14 edges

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

## Communities (82 total, 54 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "PublishWorkspaceActivity.php"
Cohesion: 0.06
Nodes (11): PublishWorkspaceActivity, PerformanceDashboardController, {closure#1}(), {closure#2}(), WorkspaceActivityController, DashboardPerformance, MessageRateComparison, WorkspaceActivity (+3 more)

### Community 4 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.11
Nodes (9): CampaignReadinessController, CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, {closure#1}(), {closure#2}(), {closure#3}() (+1 more)

### Community 6 - "WorkspacesRepository"
Cohesion: 0.14
Nodes (5): {closure#1}(), WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 11 - "Invitation"
Cohesion: 0.26
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

### Community 12 - "SubscriberCountryController.php"
Cohesion: 0.25
Nodes (3): {closure#2}(), {closure#3}(), SubscriberCountryController

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.16
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.12
Nodes (5): {closure#1}(), DispatchWelcomeStep, {closure#1}(), EventServiceProvider, LeadQualification

### Community 26 - "Illuminate\View\View"
Cohesion: 0.12
Nodes (4): AnalyticsRecordsController, ChangePasswordController, WorkspaceTemplateController, ChangePasswordRequest

### Community 30 - "User"
Cohesion: 0.21
Nodes (3): {closure#1}(), SetupController, User

### Community 31 - ".request"
Cohesion: 0.20
Nodes (3): CampaignWorkbench, TablePageSize, TableViews

### Community 33 - "Illuminate\Console\Command"
Cohesion: 0.16
Nodes (4): CheckMailboxCredentials, {closure#2}(), ImportPermissions, RemindConversationOwners

### Community 37 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 38 - "Controller"
Cohesion: 0.05
Nodes (11): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, RecordSelectionController, PermissionController (+3 more)

### Community 39 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 40 - "Sendportal\Base\Models\Message"
Cohesion: 0.06
Nodes (15): {closure#1}(), {closure#2}(), ReconcileSmtpHandoffs, {closure#1}(), OneClickController, OutreachWebhookController, ConversationOutbox, {closure#1}() (+7 more)

### Community 43 - "AutomationController.php"
Cohesion: 0.06
Nodes (12): Engagement, {closure#3}(), Engine, Tree, {closure#1}(), ProcessAutomations, {closure#1}(), Kernel (+4 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 47 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.27
Nodes (3): {closure#1}(), AudienceCampaignDispatchService, CampaignApprovalGate

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.15
Nodes (3): InvitationSignupController, PendingInvitationController, AcceptInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 56 - "LeadRepository"
Cohesion: 0.28
Nodes (3): {closure#8}(), {closure#1}(), LeadRepository

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 63 - "DnsReadiness"
Cohesion: 0.31
Nodes (3): DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

## Knowledge Gaps
- **54 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Setup.php`, `Controller`, `Workspace`, `Models/Workspace.php`, `InstallApplication`, `WorkspacesRepository`, `Invitation`, `AppServiceProvider.php`, `RegisterController.php`, `SendInvitation.php`, `InvitationSignupController.php`, `HorizonServiceProvider.php`?**
  _High betweenness centrality (0.074) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05411764705882353 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Setup.php`, `PublishWorkspaceActivity.php`, `Illuminate\Contracts\View\View`, `Workspace`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Controller`, `Invitation`, `RegisterController.php`, `Illuminate\Foundation\Http\FormRequest`, `SendInvitation.php`, `InvitationSignupController.php`, `LeadGeography`?**
  _High betweenness centrality (0.073) - this node is a cross-community bridge._
- **Should `PublishWorkspaceActivity.php` be split into smaller, more focused modules?**
  _Cohesion score 0.0611764705882353 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `ConversationController`, `PublishWorkspaceActivity.php`, `CampaignThumbnailController.php`, `EnrollRecipients.php`, `Invitation`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\RedirectResponse`, `Illuminate\View\View`, `Illuminate\Support\Facades\DB`, `AudienceController`, `User`, `Illuminate\Http\Request`, `Sendportal\Base\Models\Message`, `CountryImportController.php`, `RegisterController.php`, `InvitationSignupController.php`, `CampaignEditorController.php`, `ApiTokenController.php`, `NotificationController`, `EditorAssetController`, `CampaignReviewController.php`, `CampaignEditorController`, `MailboxController`, `ProfileController.php`, `CampaignReviewController`, `.update`?**
  _High betweenness centrality (0.067) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.11229946524064172 - nodes in this community are weakly interconnected._
- **Should `WorkspacesRepository` be split into smaller, more focused modules?**
  _Cohesion score 0.14035087719298245 - nodes in this community are weakly interconnected._