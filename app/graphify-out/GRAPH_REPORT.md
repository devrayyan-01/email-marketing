# Graph Report - app  (2026-12-21)

## Corpus Check
- 145 files · ~25,504 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 985 nodes · 2071 edges · 56 communities (26 shown, 30 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 40 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `31b3efbc`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\Request
- Setup.php
- Carbon\CarbonImmutable
- .request
- Illuminate\Database\Eloquent\Builder
- CampaignThumbnailController
- WorkspacesRepository
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- CountryImportController.php
- RouteServiceProvider
- Kernel
- DispatchOutreachFollowups.php
- DispatchOutreachFollowups.php
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- Illuminate\View\View
- CampaignEditorController.php
- Illuminate\Support\ServiceProvider
- Illuminate\Foundation\Http\FormRequest
- User
- AppServiceProvider.php
- Illuminate\Http\RedirectResponse
- Workspace
- ApiTokenController.php
- Illuminate\Contracts\View\View
- LeadApiController.php
- Controller
- Workspace
- Sendportal\Base\Models\Message
- Sendportal\Base\Models\Campaign
- TargetedDispatchController.php
- .forRequest
- MessageHistoryController.php
- WorkspaceUsersController.php
- RegisterController.php
- SubscriptionController.php
- TrustProxies.php
- CampaignWorkbench
- .update
- InvitationSignupController.php
- Resources/Workspace.php
- InvitationSignupController
- DeliveryModeController.php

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
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Models/User.php

## Import Cycles
- None detected.

## Communities (56 total, 30 thin omitted)

### Community 0 - "Illuminate\Http\Request"
Cohesion: 0.21
Nodes (4): CampaignReviewController, NotificationController, WorkflowStatusController, SwitchWorkspaceController

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.07
Nodes (10): PublishWorkspaceActivity, PerformanceDashboardController, {closure#1}(), {closure#2}(), DashboardPerformance, MessageRateComparison, WorkspaceActivity, {closure#2}() (+2 more)

### Community 4 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.13
Nodes (8): CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 6 - "WorkspacesRepository"
Cohesion: 0.14
Nodes (5): {closure#1}(), WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.07
Nodes (9): WorkspaceTemplateController, ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly (+1 more)

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (15): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+7 more)

### Community 11 - "Invitation"
Cohesion: 0.14
Nodes (4): SetupController, WorkspaceInvitationsController, {closure#1}(), SendInvitation

### Community 12 - "CountryImportController.php"
Cohesion: 0.05
Nodes (8): {closure#3}(), {closure#2}(), CountryImportController, EditorAssetController, {closure#3}(), SubscriberCountryController, AudienceTags, LeadGeography

### Community 15 - "DispatchOutreachFollowups.php"
Cohesion: 0.07
Nodes (9): {closure#1}(), DispatchOutreachFollowups, ImportPermissions, Handler, DnsReadiness, DnsTxtResolver, ReplyState, SequenceSchedule (+1 more)

### Community 16 - "DispatchOutreachFollowups.php"
Cohesion: 0.06
Nodes (7): {closure#6}(), {closure#1}(), DispatchWelcomeStep, {closure#1}(), EventServiceProvider, SignupAttribution, LeadQualification

### Community 25 - "Illuminate\View\View"
Cohesion: 0.18
Nodes (3): AnalyticsRecordsController, AudienceController, SegmentMembership

### Community 26 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 28 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.17
Nodes (4): AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider, AudienceCampaignDispatchService

### Community 29 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.16
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 30 - "User"
Cohesion: 0.16
Nodes (3): User, {closure#1}(), HorizonServiceProvider

### Community 32 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (7): ManageDelivery, DeliveryPolicy, SmtpAdapter, WorkspaceMailFactory, AppServiceProvider, {closure#1}(), {closure#6}()

### Community 34 - "Workspace"
Cohesion: 0.20
Nodes (4): WorkspaceActivityController, {closure#1}(), WorkspaceInvitationStoreRequest, Workspace

### Community 35 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 37 - "LeadApiController.php"
Cohesion: 0.13
Nodes (7): {closure#8}(), {closure#1}(), {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource, LeadRepository

### Community 38 - "Controller"
Cohesion: 0.06
Nodes (9): ChangePasswordController, ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, RecordSelectionController (+1 more)

### Community 40 - "Sendportal\Base\Models\Message"
Cohesion: 0.07
Nodes (10): {closure#1}(), OneClickController, OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, MessageReference, OutreachSenderContext, Permission (+2 more)

### Community 42 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.18
Nodes (4): {closure#1}(), PendingInvitationController, Invitation, AcceptInvitation

## Knowledge Gaps
- **30 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `Illuminate\Http\Request`, `Setup.php`, `Carbon\CarbonImmutable`, `.request`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `CountryImportController.php`, `WorkspaceUsersController.php`, `RegisterController.php`, `InvitationSignupController.php`, `Illuminate\Foundation\Http\FormRequest`?**
  _High betweenness centrality (0.080) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05152394775036284 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\Http\Request`, `CampaignThumbnailController`, `EnrollRecipients.php`, `Invitation`, `CountryImportController.php`, `Illuminate\View\View`, `CampaignEditorController.php`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\RedirectResponse`, `Workspace`, `ApiTokenController.php`, `Illuminate\Contracts\View\View`, `Sendportal\Base\Models\Message`, `WorkspaceUsersController.php`, `RegisterController.php`, `CampaignReviewController.php`, `.update`, `InvitationSignupController.php`, `InvitationSignupController`?**
  _High betweenness centrality (0.078) - this node is a cross-community bridge._
- **Should `Carbon\CarbonImmutable` be split into smaller, more focused modules?**
  _Cohesion score 0.06648936170212766 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `AppServiceProvider.php`, `Setup.php`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `WorkspaceUsersController.php`, `RegisterController.php`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.067) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.1339031339031339 - nodes in this community are weakly interconnected._
- **Should `WorkspacesRepository` be split into smaller, more focused modules?**
  _Cohesion score 0.1437908496732026 - nodes in this community are weakly interconnected._