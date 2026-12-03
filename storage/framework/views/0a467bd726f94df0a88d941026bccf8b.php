<footer class="mt-20 border-t border-border bg-midnight px-4 py-12 text-sm text-text-on-dark-muted">
    <div class="mx-auto max-w-7xl">
        <div class="flex flex-wrap justify-between gap-10">
            <div class="max-w-sm">
                <div class="flex items-center gap-2 mb-4">
                    <img src="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>?v=2" alt="" class="w-12 h-12 shrink-0" aria-hidden="true">
                    <p class="font-sans text-xl font-bold text-white">BANANU<span class="text-lime">SPORT</span>EVENT</p>
                </div>
                <p class="text-base text-white font-semibold">Olahraga, dikelola bersama.</p>
                <p class="mt-4 text-sm text-text-on-dark-muted">Platform manajemen event olahraga multi-event dan multi-sport untuk komunitas Indonesia.</p>
            </div>
            
            <div class="flex flex-wrap gap-12">
                <div>
                    <h4 class="font-semibold text-white mb-3 text-sm uppercase tracking-wide">Platform</h4>
                    <ul class="space-y-2">
                        <li><a href="<?php echo e(route('public.event')); ?>" class="text-sm hover:text-lime transition-colors">Event</a></li>
                        <li><a href="<?php echo e(route('public.pertandingan')); ?>" class="text-sm hover:text-lime transition-colors">Pertandingan</a></li>
                        <li><a href="<?php echo e(route('public.klasemen')); ?>" class="text-sm hover:text-lime transition-colors">Klasemen</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold text-white mb-3 text-sm uppercase tracking-wide">Tentang</h4>
                    <ul class="space-y-2">
                        <li><a href="<?php echo e(route('public.tentang')); ?>" class="text-sm hover:text-lime transition-colors">Tentang Kami</a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="mt-10 pt-6 border-t border-graphite flex flex-wrap justify-between gap-4 text-xs">
            <p>© 2026 BANANU<span class="text-lime">SPORT</span>EVENT. Kerangka pengembangan.</p>
            <p>Waktu tampilan WIB</p>
        </div>
    </div>
</footer>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/navigation/public-footer.blade.php ENDPATH**/ ?>