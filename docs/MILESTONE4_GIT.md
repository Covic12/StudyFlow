# Applying the Milestone 4 ZIP to the existing GitHub repository

The Milestone 4 ZIP contains the project source tree, not the `.git` directory. This preserves your existing repository history and milestone branches rather than replacing them.

From your existing local StudyFlow repository:

1. Make sure Milestone 3 is committed and your working tree is clean:
   ```bash
   git status
   git checkout milestone3
   git pull origin milestone3
   ```
2. Create the new branch:
   ```bash
   git checkout -b milestone4
   ```
3. Extract the Milestone 4 ZIP into the repository folder, allowing it to overwrite the updated project files. Do not overwrite or delete the hidden `.git` folder.
4. Review the changed files and make sure no local `backend/config/config.php`, logs, `vendor/`, or other secrets are included:
   ```bash
   git status --short
   git status --short --ignored
   git diff --check
   ```
5. Commit and push the new milestone branch:
   ```bash
   git add .
   git commit -m "Implement Milestone 4 authentication and frontend integration"
   git push -u origin milestone4
   ```

Do not merge Milestone 4 into `main` unless your instructor's submission instructions explicitly require it. Keep the earlier milestone branches unchanged.
