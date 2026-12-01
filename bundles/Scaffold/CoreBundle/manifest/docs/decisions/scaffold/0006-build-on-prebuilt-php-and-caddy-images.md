---
status: accepted
date: 2026-12-01
area: deployment
source: design discussion (backport of downstream changes into Scaffold)
---
# 0006: Build on the prebuilt scaffold-php and scaffold-caddy images

**Context:** The Dockerfile compiled the PHP extensions and built Caddy from source. A new project took 5 to 10 minutes to build everything before it could run.

**Decision:**
- The app stage of the Dockerfile starts from `chrisshennan/scaffold-php:<php-version>` (`ARG PHP_IMAGE`). Development and CI build with the `-dev` variant, which adds xdebug, pcov and Composer.
- The Caddy stage starts from `chrisshennan/scaffold-caddy:<version>`. Projects that need wildcard certificates use the `-route53` variant.
- The dev `compose.yaml` runs the same images instead of building them locally.
- Do not compile PHP extensions or Caddy in a project's Dockerfile. To change them, change the image source in https://github.com/chrisshennan/scaffold-docker-images/ and bump the tag here.
- The root files and their manifest copies change together.

**Why:**
- Getting started has to be fast: building everything took 5 to 10 minutes on a new project, which defeats a guide that is meant to get someone running quickly.
- Running the tests in a development sandbox meant rebuilding the full container each time, which was very time consuming.
- For transparency, the images are public on Docker Hub and built from public source (https://github.com/chrisshennan/scaffold-docker-images/).

**Rejected:**
- **Building PHP and Caddy from source in each project**: it is the slow path described above, repeated for every project and every sandbox.
