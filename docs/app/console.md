# Console

The app console commands are located at `/app/Console/Commands`.

Bones console documentation can be found [here](https://github.com/bayfrontmedia/bones/blob/master/docs/usage/console.md).

- [DeployApp](#deployapp)

## DeployApp

This console command is designed to help facilitate the app deployment process.

An example has been given, but you will most likely need to customize this command
depending on your application and server configuration.

The following steps are performed:

- Fetch from Git, and ensure the target exists
- Put Bones into maintenance mode
- Clear the cache
- Reset the working directory to the target. **Any uncommitted changes to tracked files will be lost.**
- Install Composer dependencies
- Run database migrations
- Cache resources
- Take Bones out of maintenance mode

If any step fails, the deployment stops and a non-zero exit code is returned.
If this happens after Bones was put into maintenance mode, it stays in maintenance mode so an incomplete deployment
is not made public. Once resolved, run the command again, or use `php bones up`.

```shell
# Deploy application
# TARGET examples: origin/master (branch), v1.0.0 (tag), or commit hash
php bones deploy:app TARGET
```