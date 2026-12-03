<?php $__env->startSection('content'); ?>
<div class="mx-auto max-w-md">
    <h1 id="content" tabindex="-1" class="font-heading text-5xl font-bold text-primary uppercase tracking-tight"><?php echo e($title); ?></h1>
    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
        <div data-form-errors tabindex="-1" class="mt-6 rounded-lg border-2 border-destructive bg-accent-50 p-5">
            <p class="font-bold text-destructive text-base">Terdapat kesalahan:</p>
            <ul class="mt-3 list-inside list-disc text-sm text-destructive space-y-1">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <li><?php echo e($error); ?></li>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </ul>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <form method="POST" action="<?php echo e(route('login')); ?>" class="mt-8 space-y-6">
        <?php echo csrf_field(); ?>
        
        <div class="space-y-2">
            <label for="email" class="block text-sm font-bold text-text-primary uppercase tracking-wide">
                Email
            </label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?php echo e(old('email')); ?>"
                autocomplete="username"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                required
                class="block w-full rounded-lg border-2 border-border bg-surface px-4 py-3 text-base font-medium focus:border-primary focus:ring-2 focus:ring-primary transition-colors duration-200"
                aria-describedby="email-hint<?php echo e($errors->has('email') ? ' email-error' : ''); ?>"
                <?php if($errors->has('email')): ?> aria-invalid="true" <?php endif; ?>
            >
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p id="email-error" class="text-destructive font-semibold text-sm mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <span id="email-hint" class="text-sm text-text-muted">Email akun internal Anda.</span>
        </div>

        <div class="space-y-2">
            <label for="password" class="block text-sm font-bold text-text-primary uppercase tracking-wide">
                Password
            </label>
            <input
                type="password"
                id="password"
                name="password"
                <?php if($errors->has('password')): ?> aria-invalid="true" aria-describedby="password-error" <?php endif; ?>
                autocomplete="current-password"
                required
                class="block w-full rounded-lg border-2 border-border bg-surface px-4 py-3 text-base font-medium focus:border-primary focus:ring-2 focus:ring-primary transition-colors duration-200"
            >
        </div>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p id="password-error" class="text-destructive font-semibold text-sm"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <button
            type="submit"
            class="w-full rounded-lg bg-accent px-6 py-4 font-bold text-on-accent text-lg uppercase tracking-wide hover:bg-accent-700 focus:ring-4 focus:ring-accent transition-all duration-200 shadow-md hover:shadow-lg"
        >
            Login
        </button>
    </form>

    <p class="mt-8 text-center text-sm text-text-secondary border-t border-border pt-6">
        Lupa password? Hubungi administrator platform. Area login ini untuk akun internal saja. Pengunjung publik tidak memerlukan akun.
    </p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/auth/login.blade.php ENDPATH**/ ?>