import { Toaster } from '@/components/ui/sonner';
import { useAppearance } from '@/hooks/use-appearance';
import { useFlashToast } from '@/hooks/use-flash-toast';

/**
 * The app's one toaster. It shows the toasts the server flashes and follows
 * the app's own appearance setting, so shadcn's sonner.tsx stays as the CLI
 * writes it.
 */
export function AppToaster() {
    const { resolvedAppearance } = useAppearance();

    useFlashToast();

    return <Toaster theme={resolvedAppearance} />;
}
