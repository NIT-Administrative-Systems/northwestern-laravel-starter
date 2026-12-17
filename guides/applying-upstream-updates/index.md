# Applying Upstream Updates

After running `composer create-project`, your application is an independent Git repository with no connection to the starter. When the starter ships fixes or new features, you can optionally cherry-pick those commits into your project.

## Knowing When Updates Are Available

Watch the starter’s repository on GitHub for releases (**Watch → Custom → Releases**) and GitHub notifies you of each one. Every release links to its section of the [changelog](https://github.com/NIT-Administrative-Systems/northwestern-laravel-starter/blob/main/CHANGELOG.md).

The version your project started from is the newest one in the `CHANGELOG.md` that `composer create-project` gave you; note it before you replace that file with your own. To see everything the starter has changed since then, compare it with `main`, putting your version in place of `v3.0.0`:

```text
https://github.com/NIT-Administrative-Systems/northwestern-laravel-starter/compare/v3.0.0...main
```

## Updating With an Agent

An application doesn’t need everything the starter has added since it was created. Take the fixes, and choose features one at a time. Applying the whole diff between two releases brings in features the application will never use, which still have to be maintained and tested, along with behavior changes nobody decided on, such as a new retention default or a removed page. A passing test suite won’t catch those, because the starter’s tests pass against the starter’s behavior.

The prompt below has a coding agent, such as Claude Code, Codex or Copilot, work through the starter’s changelog that way. It sorts each entry into fixes to port, features to ask you about, and changes that don’t apply to your application, and it waits for your answers before changing anything. Run it from your application’s repository with the two versions filled in.

Prompt

```text
Update this application from the Northwestern Laravel Starter, selectively. Don't apply the whole
diff between two starter versions. Port each upstream change on purpose, offer it to me, or skip it
with a reason.


Starting version: <the starter version this app was created from or last updated to>
Target version: <a starter release, or "latest">


If you don't know the starting version, look for a record of it in this repository (README,
AGENTS.md, a version file). If there isn't one, ask me.


## 1. Gather (read only)


- Add the starter as a remote if it isn't one already, and fetch its tags into their own namespace
  so they don't collide with this application's tags:
  git remote add starter https://github.com/NIT-Administrative-Systems/northwestern-laravel-starter.git
  git fetch --no-tags starter '+refs/tags/*:refs/tags/starter/*'
- Read the starter's CHANGELOG.md sections after the starting version, up to the target. Each entry
  is the unit of work. Map each one to its commit in git log --oneline starter/<from>..starter/<to>
  (every starter pull request is one squashed commit).
- Learn this application before judging anything: its AGENTS.md, its domains under app/Domains, its
  panels, routes and scheduled tasks, which starter features it has switched on or removed (API,
  MCP, announcements, local accounts and so on, from .env.example and config/platform.php), and
  where it deliberately differs from the starter.


## 2. Classify


Put every changelog entry in one category. If you can run subagents, give each one a release (or a
group of entries) and this application's context. Have it return one row per entry: the entry, its
commit, its category, the files here it would touch, whether it changes what users see or what
happens to data, conflicts with this application's code, and other entries it depends on.


- Fix: a bug, security or performance fix to code this application still has. Port it.
- Feature: anything that adds or changes behavior, such as a new module, page, command, scheduled
  task, setting, navigation change or default (a retention period, for example). Ask me.
- Not relevant: it touches code this application removed or a feature it doesn't use. An MCP fix
  doesn't matter to an application without an API. Skip it and say why.
- Skip: dependency version bumps and republished Filament assets (the patching cycle covers these
  unless a fix needs a newer version), comment-only changes, and the starter's own docs, changelog
  and README.


Judge relevance from this application's code, not the changelog's wording. A fix to a class this
application has rewritten may need porting by hand, or may not apply at all.


If the range crosses a major version (v2 to v3, for example), read that release's Breaking and
Removed sections first. Tell me how much of the later work depends on it before going further.


## 3. Ask me


Show me the fixes you plan to port and the entries you're skipping, with a one-line reason for each.
Then ask about each feature: what it does, what it would add here (files, migrations, scheduled
tasks, settings each environment needs), whether anything in this application suggests it's needed,
and your recommendation. Wait for my answers before changing anything.


## 4. Apply


- Work in release order, oldest first, with one commit per changelog entry or accepted feature and
  the starter version and commit in the message. Use git cherry-pick -x when it applies cleanly.
  Otherwise port it by hand from git show <commit>, fitted to this application's code.
- Keep this application's customizations. When a starter change conflicts with one, stop and ask.
- The starter edits migrations in place, and deployed databases have already run them. If a change
  alters the schema in a migration this application already has, write a new migration instead.
- After each entry, run the tests for the area you touched. At the end, run every check this
  repository's AGENTS.md lists, including the browser tests if pages changed.


## 5. Report


Record the new starter version wherever this repository keeps it. Then list what you ported, what I
declined, what you skipped and why, and what a reviewer or deployer needs to know: new defaults,
scheduled tasks, migrations and environment variables. Also list any fix this application has that
the starter lacks, such as a bug you had to work around while porting, so I can report it upstream.
Put the fixes in one pull request and each accepted feature in its own.
```

The rest of this page covers the same work by hand.

## Setup

Add the starter as a Git remote (one-time):

```bash
git remote add starter https://github.com/NIT-Administrative-Systems/northwestern-laravel-starter.git
git fetch starter
```

## Cherry-Picking Commits

1. **Fetch the latest starter commits**

   ```bash
   git fetch starter
   ```

2. **Review what’s changed**

   Browse the starter’s commit log to find the commits you want:

   ```bash
   git log starter/main --oneline
   ```

3. **Cherry-pick specific commits**

   Apply individual commits to your current branch:

   ```bash
   git cherry-pick <commit-hash>
   ```

   Or apply a range of commits:

   ```bash
   git cherry-pick <oldest-hash>^..<newest-hash>
   ```

4. **Resolve any conflicts**

   If the cherry-pick encounters conflicts (because your project has diverged), Git will pause and let you resolve them:

   ```bash
   # Review conflicts
   git status


   # Fix conflicting files, then continue
   git add .
   git cherry-pick --continue
   ```

   If a commit doesn’t apply cleanly and isn’t worth the effort, you can skip it and move on to the next one in the range:

   ```bash
   git cherry-pick --skip
   ```

   To give up on the whole cherry-pick instead, run `git cherry-pick --abort`. It returns the branch to where it was before you started, dropping any commits from the range that were already applied.

## Tips

* **Review the release notes first.** The comparison between your version and the latest release shows exactly what changed. Some commits may depend on others or require configuration changes.
* **Cherry-pick in order** when applying multiple related commits. Applying them out of sequence increases the likelihood of conflicts.

> **Tip**
>
> If a cherry-pick produces too many conflicts, it may be easier to read the commit diff (`git show <hash>`) and apply the changes manually. This is common when your project has significantly restructured a file the starter also changed.

## Alternative: Patch Files

If you prefer not to add the starter as a remote, you can apply changes from patch files:

```bash
# In a clone of the starter repo, generate patches
git format-patch <from>..<to> --stdout > upstream-fix.patch


# In your project repo, apply the patch
git am upstream-fix.patch
```
