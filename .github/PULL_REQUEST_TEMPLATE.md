# Pull Request Template

Please go through these steps before submitting your PR:

1. **Check for duplicates**

    - Ensure your PR is not a duplicate of an existing one.

2. **Before you submit:**

    - [ ] Your changes are made in a separate branch. Branch names should be descriptive and start with either the `fix/` or `feature/` prefix.  
           _Examples: `fix/signin-issue`, `feature/issue-templates`_

    - [ ] Your commit message has a clear, short title as the first line.

    - [ ] Your PR contains only one commit. If there are multiple, please squash them into one.

    - [ ] You’ve run linting and formatting checks. If any errors appear, fix them and amend the commit using `git commit --amend`.

3. **When opening the PR:**

    - [ ] Do **not** target the `main` branch. You should probably target `dev`.

    - [ ] Provide a clear and descriptive title.

    - [ ] Include a summary of your changes in the description.

    - [ ] If your PR resolves an issue, include `closes #XXXX` in the description to automatically close the related issue.

---

# Checklist:

- [ ] My code follows the style guidelines of this project
- [ ] I have performed a self-review of my code
- [ ] I have commented areas of the code that may be hard to understand
- [ ] I have updated relevant documentation where necessary
- [ ] My changes do not introduce any new warnings
- [ ] I have added tests that prove my fix/feature works
- [ ] All existing and new tests pass locally
- [ ] Any dependent changes have been merged and published in downstream modules
