<?php if(auth()->guard()->check()): ?>
    <style>
        .profile-menu {
            position: relative;
            display: inline-flex;
            margin-left: 14px;
        }

        .profile-menu summary {
            display: inline-flex;
            width: 44px;
            height: 44px;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 2px solid #fff;
            border-radius: 50%;
            color: #fff;
            cursor: pointer;
            font-weight: 700;
            list-style: none;
        }

        .profile-menu summary::-webkit-details-marker {
            display: none;
        }

        .profile-menu summary img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-menu-panel {
            position: absolute;
            z-index: 20;
            top: calc(100% + 12px);
            right: 0;
            width: min(290px, calc(100vw - 32px));
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 12px 30px rgb(15 23 42 / 18%);
            color: #334155;
        }

        .profile-menu-heading {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px;
            border-bottom: 1px solid #e2e8f0;
            color: #334155;
            font-weight: 700;
        }

        .profile-menu-heading img,
        .profile-menu-initial {
            display: inline-flex;
            width: 54px;
            height: 54px;
            flex: 0 0 54px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e8eef8;
            color: #1e4b8f;
            object-fit: cover;
            font-size: 20px;
        }

        .profile-menu-panel .profile-menu-action {
            display: flex;
            width: 100%;
            align-items: center;
            gap: 14px;
            margin: 0;
            padding: 16px 24px;
            border: 0;
            border-bottom: 1px solid #e2e8f0;
            border-radius: 0;
            background: #fff;
            color: #64748b !important;
            cursor: pointer;
            font: inherit;
            font-size: 16px;
            font-weight: 400;
            text-align: left;
            text-decoration: none !important;
        }

        .profile-menu-panel .profile-menu-action:last-child {
            border-bottom: 0;
        }

        .profile-menu-panel .profile-menu-action:hover,
        .profile-menu-panel .profile-menu-action:focus-visible {
            background: #f1f5f9;
            color: #1e4b8f !important;
        }

        .profile-menu-panel .profile-menu-action svg {
            width: 22px;
            height: 22px;
            flex: 0 0 22px;
            fill: none;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 1.8;
        }
    </style>
    <details class="profile-menu">
        <summary aria-label="Open account menu">
            <?php if(auth()->user()->profile_photo_path): ?>
                <img src="<?php echo e(route('profile.photo')); ?>" alt="">
            <?php else: ?>
                <?php echo e(mb_strtoupper(mb_substr(auth()->user()->name, 0, 1))); ?>

            <?php endif; ?>
        </summary>
        <div class="profile-menu-panel">
            <div class="profile-menu-heading">
                <?php if(auth()->user()->profile_photo_path): ?>
                    <img src="<?php echo e(route('profile.photo')); ?>" alt="">
                <?php else: ?>
                    <span class="profile-menu-initial" aria-hidden="true">
                        <?php echo e(mb_strtoupper(mb_substr(auth()->user()->name, 0, 1))); ?>

                    </span>
                <?php endif; ?>
                <span><?php echo e(auth()->user()->name); ?></span>
            </div>
            <a class="profile-menu-action" href="<?php echo e(route('profile.edit')); ?>">
                <svg aria-hidden="true" viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"></path>
                </svg>
                <span>My Profile</span>
            </a>
            <form action="<?php echo e(route('logout')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <button class="profile-menu-action" type="submit">
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M12 2v10"></path>
                        <path d="M6.2 5.8a8 8 0 1 0 11.6 0"></path>
                    </svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </details>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/partials/profile-link.blade.php ENDPATH**/ ?>