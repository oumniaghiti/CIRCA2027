
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                <?php else: ?>

                    <p class="empty">
                        No organizing team members found. Click Add Team Member to create one.
                    </p>

                <?php endif; ?>

            </div>

        <!-- ADD OR EDIT FORM -->
        <?php elseif ($action === "add" || $action === "edit"): ?>

            <a href="manage_organizers.php" class="back-btn">
                ← Back to Organizing Team
            </a>

            <div class="form-container">

                <h2>
                    <?= $action === "add" ? "Add Team Member" : "Edit Team Member" ?>
                </h2>

                <form action="manage_organizers.php" method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $action === "add" ? "save_add" : "save_edit" ?>">

                    <?php if ($action === "edit"): ?>
                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int)$organizerId ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            value="<?= e($formData["full_name"]) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="role">Role *</label>
                        <input
                            type="text"
                            id="role"
                            name="role"
                            placeholder="Example: Conference Chair"
                            value="<?= e($formData["role"]) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="institution">Institution</label>
                        <input
                            type="text"
                            id="institution"
                            name="institution"
                            placeholder="Example: CIRCA 2027"
                            value="<?= e($formData["institution"]) ?>">
                    </div>

                    <div class="form-group">
                        <label for="photo">Photo Path</label>
                        <input
                            type="text"
                            id="photo"
                            name="photo"
                            placeholder="images/organizer1.jpg"
                            value="<?= e($formData["photo"]) ?>">
                        <small class="form-help">
                            Enter the relative path of the image. This field stores a path, not an uploaded file.
                        </small>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn save-btn">
                            <?= $action === "add" ? "Add Team Member" : "Save Changes" ?>
                        </button>

                        <a href="manage_organizers.php" class="btn cancel-btn">
                            Cancel
                        </a>
                    </div>

                </form>

            </div>

        <?php endif; ?>

    </main>

</div>

</body>
</html>
