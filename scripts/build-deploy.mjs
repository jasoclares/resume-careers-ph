// Assembles a single deploy-ready folder + zip for cPanel:
//   dist/  (Vue frontend)  +  backend API (api/, lib/, vendor/)  +  .htaccess
// Usage: npm run deploy:zip
import { execSync } from 'node:child_process'
import { cpSync, existsSync, readdirSync, rmSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'

const root = process.cwd()
const dist = join(root, 'dist')
const backend = join(root, 'backend')

// 1) Remove any stale backend folders from a previous assembly
for (const name of ['api', 'lib', 'vendor', 'agency-review', 'bin']) {
  rmSync(join(dist, name), { recursive: true, force: true })
}

// 2) Merge the PHP backend into the cPanel document root
//    bin/ = CLI + cron entry points (purge-documents.php, create-reviewer.php)
for (const name of ['api', 'lib', 'vendor', 'agency-review', 'bin']) {
  cpSync(join(backend, name), join(dist, name), { recursive: true, force: true })
}

// 2b) Never ship VCS/git history inside the vendored libraries
rmSync(join(dist, 'vendor', 'tecnickcom', 'tcpdf', '.git'), { recursive: true, force: true })

// 2c) Strip vendored dev-only folders. On a cPanel docroot everything under
//     the web root is web-reachable, so TCPDF's tests/examples/tools must
//     never ship (they are web-executable PHP). Runtime needs only
//     config/, fonts/, include/ + tcpdf.php + composer autoload.
for (const p of [
  'vendor/tecnickcom/tcpdf/tests',
  'vendor/tecnickcom/tcpdf/examples',
  'vendor/tecnickcom/tcpdf/tools',
  'vendor/tecnickcom/tcpdf/scripts',
  'vendor/tecnickcom/tcpdf/.github',
]) {
  rmSync(join(dist, p), { recursive: true, force: true })
}

// 2d) Dev/test-only CLI utilities must never reach production
//     (issue-test-badge mints badges; seed-staging seeds QA data).
rmSync(join(dist, 'bin', 'issue-test-badge.php'), { force: true })
rmSync(join(dist, 'bin', 'seed-staging.php'), { force: true })
rmSync(join(dist, 'bin', 'validate-sponsors.php'), { force: true })
rmSync(join(dist, 'bin', 'test-sponsors.php'), { force: true })

// 2e) sponsors-data/ inside the docroot must NEVER exist in the zip: prod
//     data lives OUTSIDE the web root (KABARO_SPONSORS_DIR). Strip any stale
//     copies from previous assemblies so a redeploy cannot shadow them.
//     Local dev logos (public/sponsors/ -> dist/sponsors/) are ALSO stripped
//     so dev placeholders never ship. Server logos (<docroot>/sponsors/ on
//     the host) are never touched — the zip only overwrites same-name paths
//     and the zip contains no sponsors/ dir at all.
rmSync(join(dist, 'sponsors-data'), { recursive: true, force: true })
rmSync(join(dist, 'sponsors'), { recursive: true, force: true })

// 3) Make sure the production .htaccess is present (copied from public/ by `npm run build`)
if (!existsSync(join(dist, '.htaccess'))) {
  cpSync(join(root, 'public', '.htaccess'), join(dist, '.htaccess'))
}

// 4) Assemble the archive with a FIXED entry order:
//    index.html first, .htaccess second, then everything else.
//    cPanel ClamAV ships the Sanesecurity.Foxhole.JS_Zip_1 heuristic, which
//    flags any zip whose FIRST entry is a .js file. Leading with known-safe
//    files avoids that false positive. We drive tar with an explicit file
//    list (-T) so the order is deterministic regardless of filesystem order.
function listFiles (dir, base = '') {
  const out = []
  for (const entry of readdirSync(dir, { withFileTypes: true })) {
    const rel = base ? `${base}/${entry.name}` : entry.name
    if (entry.isDirectory()) out.push(...listFiles(join(dir, entry.name), rel))
    else out.push(rel)
  }
  return out
}

const files = listFiles(dist)
const ordered = [
  'index.html',
  '.htaccess',
  ...files.filter(f => f !== 'index.html' && f !== '.htaccess').sort(),
]

const listFile = join(root, '.deploy-filelist.txt')
writeFileSync(listFile, ordered.join('\n') + '\n')

// 4a) Zip (bsdtar libarchive — ships with Windows/macOS/Linux)
rmSync(join(root, 'kabaro-resume-deploy.zip'), { force: true })
execSync(`tar -a -cf kabaro-resume-deploy.zip -C "${dist}" -T "${listFile}"`, { stdio: 'inherit' })

// 4b) Same dist contents as a .tar.gz fallback (some hosts/CPMs reject zips)
rmSync(join(root, 'kabaro-resume-deploy.tar.gz'), { force: true })
execSync(`tar -czf kabaro-resume-deploy.tar.gz -C "${dist}" -T "${listFile}"`, { stdio: 'inherit' })

rmSync(listFile, { force: true })

console.log('\n✔ Deploy package ready → kabaro-resume-deploy.zip (+ .tar.gz fallback)')
console.log('  Upload it to the resume.ph.careers document root in cPanel File Manager and Extract.')