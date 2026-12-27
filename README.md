# What is neoSE?
**neoSE** is a project inspired by the legacy CMS [**SePortal**](https://web.archive.org/web/20180814144328/http://www.seportal.org/), but written from scratch. Although the original source code was consulted as a reference, the entire system has been redeveloped for several reasons:

- **Security flaws:** Like many CMS platforms from the early 2000s, SePortal proved to be insecure despite its popularity; many such systems were never patched or were left partially abandoned.
- **Compatibility with modern PHP:** These systems were written for PHP 4 or 5—as was the case with SePortal—and cann't run on PHP 8+, which are essential for maintaining security and current support.
- **Non-responsive design:** SePortal does not adapt well to mobile screens, a fundamental requirement for today’s web.

This is why **neoSE** was created: it aims to evoke the legacy of early PHP-based systems through a fresh, modern approach. It does not reuse any code from the original; instead, it rebuilds the concept from the ground up, seeking to revive the spirit of the CMS platforms from the turn of the century.

neoSE is still in a very preliminary design phase (it's essentially non-functional); features will be added gradually, with the goal of recreating the legendary CMS that served as its inspiration.

If you would like to see a demo of its development, please click on [this link](https://www.busquedaweb.com/demosweb/neose).

# 🚀 Updates for the latest version (0.2.4):

We are back with a few minor improvements to the project: neoSE now includes a table to manage active plugins. When a plugin is installed, it is added to a list that tracks its status (active or inactive), version, and other relevant details.

neoSE now checks whether the path provided in the "r" parameter refers to an internal command or a plugin to be executed—using the aforementioned table—and loads the corresponding information.

A very rudimentary translation system has also been implemented; for now, it is capable of displaying certain strings in Spanish (MX).

# 📋 License:
neoSE is distributed under the GPL-3 license but is provided "as is." Use it at your own risk; the author is not liable for data loss, file corruption, loss of profits, or any other consequences resulting from the use of this software.

The software will be updated periodically to fix any errors that may arise during its development. We recommend downloading and updating to the latest version to minimize the risk of data loss and maintain system security. Always keep backups of your important data.
