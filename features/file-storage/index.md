# File Storage

The starter keeps files on the default disk, which `FILESYSTEM_DISK` sets, and `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK` picks where Livewire holds an upload until the form saves it. Both default to `s3`. Deployed environments point the `AWS_*` variables at an S3 bucket; see [Environment Variables](https://laravel-starter.entapp.northwestern.edu/reference/environment-variables/#database-and-storage).

Locally, either works. [RustFS](https://laravel-starter.entapp.northwestern.edu/features/file-storage/#rustfs) is an S3-compatible server that matches deployed environments; with the default `s3` settings, uploads such as a CSV of people to add to a role, table exports and Wildcard photos fail until it is running. The [local disk](https://laravel-starter.entapp.northwestern.edu/features/file-storage/#local-disk) needs nothing else running.

## RustFS

Laravel Herd Pro runs RustFS as a service, and `herd init` installs it from `herd.yml` (RustFS 1.0.4).

1. **Create a bucket**

   Create a bucket for local object storage in the RustFS console (`http://localhost:9001` in Herd, signing in as `herd` / `secretkey`):

   ```text
   your-project-name
   ```

2. **Save a CORS rule**

   Open the bucket’s settings, edit **Bucket CORS**, and save the default rule. Livewire uploads files directly from the browser to the bucket, and RustFS sends no CORS headers until a rule exists.

3. **Point `.env.example` at the bucket**

   .env.example

   ```bash
   AWS_URL=https://rustfs.herd.test/your-project-name
   AWS_ENDPOINT=https://rustfs.herd.test
   AWS_BUCKET=your-project-name
   ```

   Replace `test` in `AWS_URL` and `AWS_ENDPOINT` with your Herd TLD (use `rustfs-9000.herd.<tld>` on Windows). `AWS_URL` ends with the bucket name.

With **Serve over HTTPS** enabled in Herd’s RustFS service settings, the S3 API is available at `https://rustfs.herd.<tld>` on macOS and `https://rustfs-9000.herd.<tld>` on Windows, where `<tld>` is your Herd TLD.

You can also create the bucket and its CORS rule from the command line with the RustFS CLI, [`rc`](https://github.com/rustfs/cli) (`brew install rustfs/tap/rc` on macOS):

```bash
rc alias set local https://rustfs.herd.test herd secretkey
rc bucket create local/your-project-name
echo '{"CORSRules":[{"AllowedOrigins":["*"],"AllowedMethods":["GET","PUT","POST","DELETE","HEAD"],"AllowedHeaders":["*"],"ExposeHeaders":["ETag"]}]}' \
    | rc bucket cors set local/your-project-name -
```

> **Windows**
>
> Herd’s **Internal API Port** (Settings → General) defaults to `9001`, the same port as the RustFS console. Change it to another port, such as `9009`, before starting RustFS, or the `herd` CLI can fail with access denied errors.

> **Note**
>
> If Herd no longer offers the version `herd.yml` requests, `herd init` stops with `Service rustfs with version … not found`. `herd services:versions rustfs` lists the versions Herd offers; change `version` in `herd.yml` to one of them.

## Local Disk

Without RustFS, set both disks to `local` in your `.env`:

.env

```bash
FILESYSTEM_DISK=local
LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK=local
```

Files are then kept in `storage/app/private`. Livewire sends uploads to the application’s own upload endpoint instead of to a bucket, so there is no CORS rule to set. The local disk has `serve` enabled, so `Storage::temporaryUrl()` returns a signed `/storage/...` link that the application serves itself.

Table exports and [Wildcard photos](https://laravel-starter.entapp.northwestern.edu/northwestern-integrations/wildcard-photos/) follow the default disk too, and `php artisan config:validate` checks the `s3` disk only when it is the default.
