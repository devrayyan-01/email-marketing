# Graph Report - app  (2026-12-22)

## Corpus Check
- 161 files · ~30,567 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1120 nodes · 2397 edges · 70 communities (27 shown, 43 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 43 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `32615458`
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
- Illuminate\Http\RedirectResponse
- AudienceController.php
- SequenceSchedule
- Illuminate\Validation\ValidationException
- ChangePasswordController.php
- User
- WorkflowStatusController.php
- AppServiceProvider.php
- Illuminate\Console\Command
- Workspace
- WorkspaceActivityController.php
- Illuminate\Http\Request
- LeadApiController.php
- Controller
- Workspace
- Sendportal\Base\Models\Message
- Illuminate\Support\Facades\DB
- CountryImportController.php
- AutomationController.php
- OutreachWebhookController.php
- Workspace
- RegisterController.php
- Sendportal\Base\Models\Campaign
- Exception
- AudienceTags.php
- InvitationSignupController.php
- Resources/Workspace.php
- HorizonServiceProvider.php
- TargetedDispatchController.php
- LeadRepository
- CampaignEditorController.php
- Carbon\CarbonImmutable
- LeadGeography
- WorkspaceUsersController.php
- ConfirmPasswordController
- VerificationController
- NotificationController
- TrustProxies.php
- EditorAssetController
- RecordSelectionController.php
- RedirectIfAuthenticated.php
- CampaignEditorController

## God Nodes (most connected - your core abstractions)
1. `Controller` - 55 edges
2. `Workspace` - 48 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `OutreachController` - 18 edges
7. `AudienceController` - 16 edges
8. `DeliveryPolicy` - 15 edges
9. `AutomationController` - 14 edges
10. `ConversationController` - 13 edges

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

## Communities (70 total, 43 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 3 - "Illuminate\Contracts\View\View"
Cohesion: 0.08
Nodes (8): LoginController, ProfileController, CampaignWorkbenchController, {closure#1}(), ProfileUpdateRequest, CampaignWorkbench, TablePageSize, TableViews

### Community 4 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.11
Nodes (9): CampaignReadinessController, CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, {closure#1}(), {closure#2}(), {closure#3}() (+1 more)

### Community 6 - "WorkspacesRepository"
Cohesion: 0.12
Nodes (7): {closure#1}(), WorkspacesController, WorkspaceStoreRequest, WorkspaceUpdateRequest, WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.11
Nodes (7): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.06
Nodes (22): PerformanceDashboardController, {closure#1}(), {closure#2}(), ReplyController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}() (+14 more)

### Community 11 - "Invitation"
Cohesion: 0.16
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

### Community 12 - "SubscriberCountryController.php"
Cohesion: 0.25
Nodes (3): {closure#2}(), {closure#3}(), SubscriberCountryController

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.12
Nodes (5): {closure#1}(), DispatchWelcomeStep, {closure#1}(), EventServiceProvider, LeadQualification

### Community 25 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.06
Nodes (12): ApiTokenController, CampaignReviewController, EditorSettingsController, MailboxController, {closure#1}(), MessageHistoryController, OutreachController, {closure#1}() (+4 more)

### Community 26 - "AudienceController.php"
Cohesion: 0.06
Nodes (7): AnalyticsRecordsController, AudienceController, {closure#6}(), WorkspaceTemplateController, AudienceCampaignDispatchService, SegmentMembership, SignupAttribution

### Community 32 - "AppServiceProvider.php"
Cohesion: 0.05
Nodes (10): DeliveryModeController, ManageDelivery, DeliveryPolicy, WorkspaceMailFactory, AppServiceProvider, {closure#1}(), {closure#6}(), AudienceServiceProvider (+2 more)

### Community 33 - "Illuminate\Console\Command"
Cohesion: 0.16
Nodes (5): ImportPermissions, ProcessAutomations, ReconcileSmtpHandoffs, RemindConversationOwners, MessageReference

### Community 34 - "Workspace"
Cohesion: 0.21
Nodes (3): CreateWorkspaceRequest, {closure#1}(), WorkspaceInvitationStoreRequest

### Community 35 - "WorkspaceActivityController.php"
Cohesion: 0.24
Nodes (4): {closure#2}(), {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 37 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 38 - "Controller"
Cohesion: 0.21
Nodes (3): ForgotPasswordController, ResetPasswordController, Controller

### Community 40 - "Sendportal\Base\Models\Message"
Cohesion: 0.07
Nodes (12): {closure#1}(), {closure#2}(), {closure#1}(), ConversationOutbox, {closure#1}(), DispatchSubscribedMessage, GuardedSmtpTransport, OutreachSenderContext (+4 more)

### Community 43 - "AutomationController.php"
Cohesion: 0.07
Nodes (11): {closure#3}(), Engine, Tree, {closure#1}(), Handler, {closure#5}(), {closure#6}(), {closure#7}() (+3 more)

### Community 45 - "Workspace"
Cohesion: 0.25
Nodes (3): WorkspaceActivityController, SwitchWorkspaceController, Workspace

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 47 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.29
Nodes (3): {closure#1}(), {closure#1}(), CampaignApprovalGate

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), InvitationSignupController, PendingInvitationController, AcceptInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 56 - "LeadRepository"
Cohesion: 0.28
Nodes (3): {closure#8}(), {closure#1}(), LeadRepository

### Community 58 - "Carbon\CarbonImmutable"
Cohesion: 0.22
Nodes (4): CheckMailboxCredentials, {closure#2}(), MailboxSafety, MessageRateComparison

## Knowledge Gaps
- **43 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `ConversationController`, `Illuminate\Contracts\View\View`, `CampaignThumbnailController.php`, `WorkspacesRepository`, `EnrollRecipients.php`, `Invitation`, `Illuminate\Http\RedirectResponse`, `AudienceController.php`, `Illuminate\Validation\ValidationException`, `ChangePasswordController.php`, `WorkflowStatusController.php`, `Illuminate\Http\Request`, `CountryImportController.php`, `OutreachWebhookController.php`, `Workspace`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`, `CampaignEditorController.php`, `WorkspaceUsersController.php`, `ConfirmPasswordController`, `VerificationController`, `NotificationController`, `EditorAssetController`, `RecordSelectionController.php`, `CampaignEditorController`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `AppServiceProvider.php`, `Setup.php`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`, `HorizonServiceProvider.php`, `WorkspaceUsersController.php`?**
  _High betweenness centrality (0.070) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.07751937984496124 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Setup.php`, `PublishWorkspaceActivity.php`, `Illuminate\Contracts\View\View`, `WorkspaceActivityController.php`, `Workspace`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `EnrollRecipients.php`, `Invitation`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`, `LeadGeography`, `WorkspaceUsersController.php`, `User`?**
  _High betweenness centrality (0.041) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.11229946524064172 - nodes in this community are weakly interconnected._
- **Should `WorkspacesRepository` be split into smaller, more focused modules?**
  _Cohesion score 0.11956521739130435 - nodes in this community are weakly interconnected._