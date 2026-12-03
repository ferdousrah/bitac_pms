<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /*
     * ⚠️ Several centres (2026-10-26). The super admin manages every account.
     * A **Centre Admin** (`manage users`, posted to one centre) manages only
     * their own centre's ordinary staff: the list shows only them, a new
     * account is put in their centre, and no admin-level role
     * (User::privilegedRoles()) can be granted or touched — whoever can hand
     * out `manage users` or reset an admin's password can become anything.
     */
    private function global(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    /** Roles this viewer may put on an account. */
    private function grantableRoles()
    {
        $roles = Role::orderBy('name')->pluck('name');

        return $this->global() ? $roles : $roles->diff(User::privilegedRoles())->values();
    }

    private function centres()
    {
        return $this->global()
            ? \App\Models\Center::orderBy('id')->get(['id', 'name', 'code', 'is_active'])
            : \App\Models\Center::whereKey(auth()->user()->center_id ?: 0)->get(['id', 'name', 'code', 'is_active']);
    }

    /** A refusal for an account this viewer may not administer, else null. */
    private function refuse(User $user)
    {
        return auth()->user()->canAdminister($user)
            ? null
            : redirect()->route('admin.users.index')->with('error',
                "{$user->name} is not an account you can manage — it is at another centre or holds an admin role.");
    }

    /**
     * The centre a saved account belongs to. A centre admin's accounts are
     * always at their own centre. The super admin picks one — and may leave it
     * blank only for an account that looks across centres (Head Office).
     */
    private function centreFor(Request $request): ?int
    {
        if (! $this->global()) {
            return (int) auth()->user()->center_id;
        }

        return $request->integer('center_id') ?: null;
    }

    private function crossCentreRole(string $role): bool
    {
        return in_array($role, $this->crossCentreRoleNames(), true);
    }

    /** Roles whose holders look across centres, so they may have no centre. */
    private function crossCentreRoleNames(): array
    {
        return Role::query()
            ->whereIn('name', ['super-admin', 'super_admin'])
            ->orWhereHas('permissions', fn ($q) => $q->where('name', 'view all centres'))
            ->pluck('name')->all();
    }

    public function index(Request $request)
    {
        $query = User::with(['roles', 'section.parent', 'center:id,name,code']);

        if (! $this->global()) {
            $query->where('center_id', auth()->user()->center_id ?: 0);
        } elseif ($request->input('center_id') === 'none') {
            $query->whereNull('center_id');
        } elseif ($c = $request->integer('center_id')) {
            $query->where('center_id', $c);
        }

        // ⚠️ One box, every obvious thing someone types: a name, an email, a
        // designation, the section they are posted to, or their role. Looking
        // for "CNC" or "Assistant Engineer" and getting nothing is what makes a
        // search box feel broken.
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%")
                  ->orWhereHas('section', fn ($x) => $x->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%"))
                  ->orWhereHas('roles', fn ($x) => $x->where('name', 'like', "%{$search}%"));
            });
        }

        if ($role = $request->input('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        // A shop's own people are posted to the shop; its benches are separate
        // sections, so filtering a shop deliberately does NOT sweep them in —
        // pick the bench to see the bench.
        if ($sectionId = $request->integer('section_id')) {
            $query->where('section_id', $sectionId);
        }
        if ($request->input('section_id') === 'none') {
            $query->whereNull('section_id');
        }

        if (in_array($request->input('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $sort = $request->input('sort', 'id');
        $dir  = $request->input('dir', 'desc');
        $allowed = ['id', 'name', 'email', 'created_at'];
        if (in_array($sort, $allowed)) {
            $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->latest();
        }

        $users = $query->paginate(20);

        // Only a super admin may delete, so only they pay for working out
        // which rows could be — and even then it is nine queries for the whole
        // page, not nine per row. A row the guard would refuse is not offered.
        $viewer = $request->user();
        $canDelete = $viewer?->isSuperAdmin()
            ? array_diff(User::hardDeletableIds($users->pluck('id')->all()), [$viewer->id])
            : [];

        $users = $users->withQueryString()
            ->through(fn ($u) => [
                'id'          => $u->id,
                'name'        => $u->name,
                'email'       => $u->email,
                'avatar_url'  => $u->avatar_url,
                'designation' => $u->designation,
                'roles'       => $u->roles->pluck('name'),
                'section'     => $u->section ? [
                    'name'        => $u->section->name,
                    'code'        => $u->section->code,
                    // Whether this is a shop or a bench inside one is the whole
                    // difference in what the person does — say which.
                    'parent_name' => $u->section->parent?->name,
                ] : null,
                'center'      => $u->center ? ['name' => $u->center->name, 'code' => $u->center->code] : null,
                'is_active'   => (bool) $u->is_active,
                'created_at'  => $u->created_at->format('d/m/Y'),
                // A post handed over to the next person — to whom (PostHandover).
                'retired_to'  => $u->handed_over_to_id ? User::whereKey($u->handed_over_to_id)->value('name') : null,
                'can_delete'  => in_array($u->id, $canDelete, true),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users'    => $users,
            'roles'    => Role::orderBy('name')->pluck('name'),
            'sections' => \App\Models\Section::hierarchicalOptions(),
            'centers'  => $this->global() ? $this->centres() : [],
            'filters'  => [
                'center_id'  => $request->input('center_id', ''),
                'search'     => $request->input('search', ''),
                'role'       => $request->input('role', ''),
                'section_id' => $request->input('section_id', ''),
                'status'     => $request->input('status', ''),
                'sort'       => $sort,
                'dir'        => $dir,
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Users/CreateEdit', [
            'roles'    => $this->grantableRoles(),
            'sections' => \App\Models\Section::hierarchicalOptions(),
            'centers'  => $this->centres(),
            'canPickCentre' => $this->global(),
            'crossCentreRoles' => $this->crossCentreRoleNames(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|unique:users',
            'phone'       => 'nullable|string|max:40',
            'designation' => 'nullable|string|max:120',
            'password'    => 'required|string|min:8|confirmed',
            'role'        => ['required', \Illuminate\Validation\Rule::in($this->grantableRoles()->all())],
            'center_id'   => 'nullable|exists:centers,id',
            'section_id'  => 'nullable|exists:sections,id',
            'is_active'   => 'nullable|boolean',
            'signature'   => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        $centre = $this->centreFor($request);
        if (! $centre && ! $this->crossCentreRole($validated['role'])) {
            return back()->withErrors(['center_id' => 'Pick the centre this person works at.'])->withInput();
        }

        $user = User::create([
            'name'           => $validated['name'],
            'email'          => $validated['email'],
            'phone'          => $validated['phone'] ?? null,
            'designation'    => $validated['designation'] ?? null,
            'password'       => $validated['password'], // cast 'hashed' auto-hashes
            'is_active'      => $validated['is_active'] ?? true,
            'section_id'     => $validated['section_id'] ?? null,
            'center_id'      => $centre,
        ]);
        $user->assignRole($validated['role']);

        // A signature given on the create form becomes their first — and so
        // their default. More are added afterwards from the edit page, which
        // is where the full signature manager lives (it needs a user id).
        if ($request->hasFile('signature')) {
            \App\Models\UserSignature::create([
                'user_id'    => $user->id,
                'label'      => 'Signature',
                'path'       => $request->file('signature')->store('signatures', 'public'),
                'is_default' => true,
            ]);
        }

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        if ($r = $this->refuse($user)) return $r;
        $user->load('roles');
        return Inertia::render('Admin/Users/CreateEdit', [
            'user'  => [
                'id'        => $user->id,
                'name'      => $user->name,
                'email'     => $user->email,
                'phone'     => $user->phone,
                'designation' => $user->designation,
                'signature_url' => $user->signature_url,
                // The user's signature blocks, default first — managed by
                // their own routes on the edit page, not by this form's submit.
                'signatures' => $user->signatures()->get(['id', 'label', 'path', 'is_default'])
                    ->map(fn ($s) => ['id' => $s->id, 'label' => $s->label, 'url' => $s->url, 'is_default' => $s->is_default])
                    ->values(),
                'is_active' => (bool) $user->is_active,
                'deactivation_reason' => $user->deactivation_reason,
                'roles'     => $user->roles->pluck('name'),
                'section_id'=> $user->section_id,
                'center_id' => $user->center_id,
                // Has this account done anything? Then renaming it would put a
                // new name on all of it — the page says to hand over instead.
                'has_history'   => ! in_array($user->id, User::hardDeletableIds([$user->id]), true)
                    || \App\Services\PostHandover::preview($user) !== [],
                'handed_over_to' => $user->handed_over_to_id
                    ? ['id' => $user->handed_over_to_id, 'name' => User::whereKey($user->handed_over_to_id)->value('name'),
                       'at' => $user->handed_over_at?->format('d M Y')]
                    : null,
                'took_over_from' => ($prev = User::where('handed_over_to_id', $user->id)->first(['id', 'name', 'handed_over_at']))
                    ? ['id' => $prev->id, 'name' => $prev->name, 'at' => $prev->handed_over_at?->format('d M Y')]
                    : null,
            ],
            // What would move to the next person if the post were handed over.
            'handover' => $user->is_active && ! $user->handed_over_to_id && $user->id !== auth()->id()
                ? \App\Services\PostHandover::preview($user)
                : null,
            'roles'    => $this->grantableRoles(),
            'sections' => \App\Models\Section::hierarchicalOptions(),
            'centers'  => $this->centres(),
            'canPickCentre' => $this->global(),
            'crossCentreRoles' => $this->crossCentreRoleNames(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        if ($r = $this->refuse($user)) return $r;

        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'email'               => 'required|email|unique:users,email,' . $user->id,
            'phone'               => 'nullable|string|max:40',
            'designation'         => 'nullable|string|max:120',
            'role'                => ['required', \Illuminate\Validation\Rule::in($this->grantableRoles()->all())],
            'center_id'           => 'nullable|exists:centers,id',
            'section_id'          => 'nullable|exists:sections,id',
            'is_active'           => 'nullable|boolean',
            'password'            => 'nullable|string|min:8',
            'deactivation_reason' => 'nullable|string|max:500',
        ]);

        $centre = $this->centreFor($request);
        if (! $centre && ! $this->crossCentreRole($validated['role'])) {
            return back()->withErrors(['center_id' => 'Pick the centre this person works at.']);
        }

        $data = [
            'center_id'   => $centre,
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'phone'       => $validated['phone'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'section_id'  => $validated['section_id'] ?? null,
        ];

        // Signatures are NOT part of this form any more — a user may hold
        // several, so they are added, re-defaulted and removed one at a time
        // through UserSignatureController from the card on this page.

        // Password update (optional)
        if (!empty($validated['password'])) {
            $data['password'] = $validated['password']; // cast auto-hashes
        }

        // Active status handling
        $wasActive = (bool) $user->is_active;
        $willBeActive = $request->has('is_active') ? (bool) $validated['is_active'] : $wasActive;
        if ($user->handed_over_to_id && $willBeActive) {
            return back()->with('error', "{$user->name}'s post was handed over — the account stays retired so that record stays theirs.");
        }
        $data['is_active'] = $willBeActive;

        if ($wasActive && !$willBeActive) {
            // Deactivating
            $data['deactivated_at'] = now();
            $data['deactivation_reason'] = $validated['deactivation_reason'] ?? null;
        } elseif (!$wasActive && $willBeActive) {
            // Reactivating
            $data['deactivated_at'] = null;
            $data['deactivation_reason'] = null;
        }

        $user->update($data);
        $user->syncRoles([$validated['role']]);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function deactivate(Request $request, User $user)
    {
        if ($r = $this->refuse($user)) return $r;
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        $user->update([
            'is_active'           => false,
            'deactivated_at'      => now(),
            'deactivation_reason' => $request->input('reason'),
        ]);
        return back()->with('success', 'User deactivated.');
    }

    /**
     * The post goes to the next person (BITAC, 2026-11-01). The account is NOT
     * renamed — everything the outgoing officer signed and approved must keep
     * their name and their signature. App\Services\PostHandover retires that
     * account, opens a new one on the post's email with the same role(s),
     * centre and posting, and moves only what was still waiting on the post.
     */
    public function handOver(Request $request, User $user)
    {
        if ($r = $this->refuse($user)) return $r;
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot hand over your own account — ask another admin.');
        }
        if ($user->handed_over_to_id) {
            return back()->with('error', "{$user->name}'s post has already been handed over.");
        }
        if (! $user->is_active) {
            return back()->with('error', "{$user->name}'s account is deactivated — activate it first, or create the new person's account directly.");
        }

        $data = $request->validate([
            'new_name'        => 'required|string|max:255',
            'new_phone'       => 'nullable|string|max:40',
            'new_designation' => 'nullable|string|max:120',
            'new_password'    => 'required|string|min:8',
        ], [], ['new_name' => 'name', 'new_password' => 'password']);

        if (mb_strtolower(trim($data['new_name'])) === mb_strtolower(trim($user->name))) {
            return back()->withErrors(['new_name' => 'That is the same name — hand over is for a different person taking the post.']);
        }

        [$to, $moved] = \App\Services\PostHandover::handOver($user, [
            'name' => trim($data['new_name']), 'password' => $data['new_password'],
            'phone' => $data['new_phone'] ?? null, 'designation' => $data['new_designation'] ?? null,
        ], auth()->user());

        $what = $moved ? ' Moved to them: ' . collect($moved)->map(fn ($n, $l) => "{$n} {$l}")->implode(', ') . '.' : '';

        return redirect()->route('admin.users.edit', $to)->with('success',
            "The post is now {$to->name}'s ({$to->email}). {$user->name}'s account is retired with everything done on it, under their name."
            . $what . ' Add the new person\'s signature below.');
    }

    public function activate(User $user)
    {
        if ($user->handed_over_to_id) {
            return back()->with('error', "{$user->name}'s post was handed over — the account stays retired so that record stays theirs.");
        }
        if ($r = $this->refuse($user)) return $r;
        $user->update([
            'is_active'           => true,
            'deactivated_at'      => null,
            'deactivation_reason' => null,
        ]);
        return back()->with('success', 'User activated.');
    }

    /**
     * Hard-delete an account — only one that has done nothing.
     *
     * ⚠️ `quotations.created_by` and `work_orders.created_by` are ON DELETE
     * CASCADE, so deleting a user does not orphan their work, it TAKES it —
     * and a work order carries its deliveries, invoices, payments, QC
     * inspections, operation sheets and production logs down with it. This
     * used to be an unguarded `$user->delete()`.
     *
     * Retiring someone who has worked is **Deactivate** (`is_active = false`,
     * which LoginRequest honours): the account stops working, and everything
     * they did stays on the record with their name on it.
     */
    public function destroy(User $user)
    {
        // The route is behind `role:super-admin`; this says so again, because
        // an account and everything hanging off it is not something to lose to
        // a route file someone widened by accident.
        if (! auth()->user()?->isSuperAdmin()) {
            return back()->with('error', 'Only a super admin can delete a staff account. Deactivate it instead.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($footprint = $user->destructiveFootprint()) {
            $what = collect($footprint)->map(fn ($n, $label) => "{$n} {$label}")->implode(', ');

            return back()->with('error', sprintf(
                'Deleting %s would also destroy %s. Deactivate the account instead — '
                . 'it stops working and their work stays on the record.',
                $user->name, $what,
            ));
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    public function show(User $user)
    {
        return redirect()->route('admin.users.edit', $user);
    }
}
