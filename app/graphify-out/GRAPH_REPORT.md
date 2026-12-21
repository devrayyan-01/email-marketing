# Graph Report - app  (2026-12-21)

## Corpus Check
- 143 files · ~25,067 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 963 nodes · 2022 edges · 50 communities (20 shown, 30 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 40 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ad80ead3`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- SubscriberCountryController.php
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- Illuminate\Database\Eloquent\Builder
- CampaignThumbnailController.php
- WorkspacesRepository
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- CountryImportController.php
- RouteServiceProvider
- Kernel
- DnsReadiness
- DispatchOutreachFollowups.php
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- Illuminate\Http\Request
- CampaignEditorController.php
- Illuminate\Support\ServiceProvider
- Illuminate\Foundation\Http\FormRequest
- User
- AppServiceProvider.php
- LeadGeography
- AudienceTags
- HorizonServiceProvider.php
- AudienceController.php
- Controller
- Workspace
- Sendportal\Base\Models\Message
- Sendportal\Base\Models\Campaign
- {closure#2}
- EditorAssetController
- RegisterController.php
- RecordSelectionController.php
- SendInvitation.php
- InvitationSignupController.php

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
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (50 total, 30 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.06
Nodes (12): ImportPermissions, PublishWorkspaceActivity, PerformanceDashboardController, {closure#1}(), {closure#2}(), WorkspaceActivityController, DashboardPerformance, MessageRateComparison (+4 more)

### Community 3 - "Illuminate\Contracts\View\View"
Cohesion: 0.07
Nodes (8): ProfileController, CampaignWorkbenchController, {closure#1}(), WorkspaceTemplateController, ProfileUpdateRequest, CampaignWorkbench, TablePageSize, TableViews

### Community 4 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.08
Nodes (12): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest, CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, {closure#1}() (+4 more)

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
Nodes (16): NotificationController, {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}() (+8 more)

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 16 - "DispatchOutreachFollowups.php"
Cohesion: 0.06
Nodes (9): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule, {closure#1}(), EventServiceProvider (+1 more)

### Community 25 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (17): AnalyticsRecordsController, AudienceController, InvitationSignupController, DeliveryModeController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController (+9 more)

### Community 26 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 28 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.17
Nodes (4): AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider, AudienceCampaignDispatchService

### Community 29 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (8): ChangePasswordController, WorkspacesController, ChangePasswordRequest, CreateWorkspaceRequest, {closure#1}(), WorkspaceInvitationStoreRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 30 - "User"
Cohesion: 0.12
Nodes (5): {closure#1}(), SetupController, WorkspaceUsersController, User, RemoveUserFromWorkspace

### Community 32 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (8): ManageDelivery, DeliveryPolicy, SmtpAdapter, WorkspaceMailFactory, AppServiceProvider, {closure#1}(), {closure#6}(), {closure#7}()

### Community 38 - "Controller"
Cohesion: 0.06
Nodes (9): ApiTokenController, ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, ApiTokenStoreRequest (+1 more)

### Community 40 - "Sendportal\Base\Models\Message"
Cohesion: 0.08
Nodes (9): {closure#1}(), OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, MessageReference, OutreachSenderContext, Permission, SafeContent (+1 more)

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.19
Nodes (3): PendingInvitationController, Invitation, AcceptInvitation

## Knowledge Gaps
- **30 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `LeadGeography`, `Carbon\CarbonImmutable`, `Illuminate\Contracts\View\View`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Invitation`, `RegisterController.php`, `SendInvitation.php`, `InvitationSignupController.php`, `Illuminate\Http\Request`, `Illuminate\Foundation\Http\FormRequest`, `User`?**
  _High betweenness centrality (0.082) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Carbon\CarbonImmutable`, `Illuminate\Contracts\View\View`, `CampaignThumbnailController.php`, `Sendportal\Base\Models\Message`, `EnrollRecipients.php`, `Invitation`, `CountryImportController.php`, `EditorAssetController`, `RegisterController.php`, `RecordSelectionController.php`, `InvitationSignupController.php`, `Illuminate\Http\Request`, `CampaignEditorController.php`, `Illuminate\Foundation\Http\FormRequest`, `User`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.080) - this node is a cross-community bridge._
- **Should `Carbon\CarbonImmutable` be split into smaller, more focused modules?**
  _Cohesion score 0.05844155844155844 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `AppServiceProvider.php`, `HorizonServiceProvider.php`, `WorkspacesRepository`, `Workspace`, `Models/Workspace.php`, `InstallApplication`, `Invitation`, `RegisterController.php`, `SendInvitation.php`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.069) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.07180851063829788 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.08461538461538462 - nodes in this community are weakly interconnected._