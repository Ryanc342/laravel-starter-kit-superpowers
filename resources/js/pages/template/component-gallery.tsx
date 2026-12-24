import { Head } from '@inertiajs/react';
import {
    BoldIcon,
    ChevronRightIcon,
    FileTextIcon,
    HomeIcon,
    InboxIcon,
    PlusIcon,
    SearchIcon,
    SettingsIcon,
    StarIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useRef } from 'react';
import { Bar, BarChart, XAxis } from 'recharts';
import { toast } from 'sonner';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { AspectRatio } from '@/components/ui/aspect-ratio';
import {
    Attachment,
    AttachmentContent,
    AttachmentDescription,
    AttachmentMedia,
    AttachmentTitle,
} from '@/components/ui/attachment';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { Bubble, BubbleContent, BubbleGroup } from '@/components/ui/bubble';
import { Button } from '@/components/ui/button';
import { ButtonGroup } from '@/components/ui/button-group';
import { Calendar } from '@/components/ui/calendar';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Carousel,
    CarouselContent,
    CarouselItem,
    CarouselNext,
    CarouselPrevious,
} from '@/components/ui/carousel';
import type { ChartConfig } from '@/components/ui/chart';
import { ChartContainer } from '@/components/ui/chart';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Combobox,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
} from '@/components/ui/combobox';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    ContextMenu,
    ContextMenuContent,
    ContextMenuItem,
    ContextMenuTrigger,
} from '@/components/ui/context-menu';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { DirectionProvider } from '@/components/ui/direction';
import {
    Drawer,
    DrawerContent,
    DrawerDescription,
    DrawerHeader,
    DrawerTitle,
} from '@/components/ui/drawer';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import {
    HoverCard,
    HoverCardContent,
    HoverCardTrigger,
} from '@/components/ui/hover-card';
import { Icon } from '@/components/ui/icon';
import { Input } from '@/components/ui/input';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import {
    Item,
    ItemContent,
    ItemDescription,
    ItemTitle,
} from '@/components/ui/item';
import { Kbd } from '@/components/ui/kbd';
import { Label } from '@/components/ui/label';
import { Marker, MarkerContent, MarkerIcon } from '@/components/ui/marker';
import {
    Message,
    MessageAvatar,
    MessageContent,
    MessageGroup,
} from '@/components/ui/message';
import {
    MessageScroller,
    MessageScrollerContent,
    MessageScrollerItem,
    MessageScrollerProvider,
    MessageScrollerViewport,
} from '@/components/ui/message-scroller';
import {
    Menubar,
    MenubarContent,
    MenubarItem,
    MenubarMenu,
    MenubarTrigger,
} from '@/components/ui/menubar';
import {
    NavigationMenu,
    NavigationMenuContent,
    NavigationMenuItem,
    NavigationMenuLink,
    NavigationMenuList,
    NavigationMenuTrigger,
} from '@/components/ui/navigation-menu';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import { PlaceholderPattern } from '@/components/ui/placeholder-pattern';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Progress } from '@/components/ui/progress';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    ResizableHandle,
    ResizablePanel,
    ResizablePanelGroup,
} from '@/components/ui/resizable';
import { ScrollArea } from '@/components/ui/scroll-area';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarProvider,
} from '@/components/ui/sidebar';
import { Skeleton } from '@/components/ui/skeleton';
import { Slider } from '@/components/ui/slider';
import { Toaster } from '@/components/ui/sonner';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { Toggle } from '@/components/ui/toggle';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

/**
 * A test-only page: the page sweep opens it once for each file in
 * components/ui and checks that component, in normal use and open where it
 * opens, the way it checks the project's pages. No route serves it.
 */

const fruits = ['Apple', 'Banana', 'Cherry'];

const chartConfig = {
    orders: { label: 'Orders', color: 'var(--chart-1)' },
} satisfies ChartConfig;

const chartData = [
    { month: 'Jan', orders: 12 },
    { month: 'Feb', orders: 18 },
    { month: 'Mar', orders: 9 },
];

function OpenContextMenu() {
    const trigger = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const box = trigger.current?.getBoundingClientRect();

        trigger.current?.dispatchEvent(
            new MouseEvent('contextmenu', {
                bubbles: true,
                clientX: (box?.left ?? 0) + 10,
                clientY: (box?.top ?? 0) + 10,
            }),
        );
    }, []);

    return (
        <ContextMenu>
            <ContextMenuTrigger asChild>
                <div
                    ref={trigger}
                    className="flex h-24 items-center justify-center rounded-xl border border-dashed text-sm"
                >
                    Right-click here
                </div>
            </ContextMenuTrigger>
            <ContextMenuContent>
                <ContextMenuItem>Rename</ContextMenuItem>
                <ContextMenuItem>Duplicate</ContextMenuItem>
            </ContextMenuContent>
        </ContextMenu>
    );
}

function ShowToast() {
    useEffect(() => {
        toast('Invoice sent', { toasterId: 'component-gallery' });
    }, []);

    return <Toaster id="component-gallery" />;
}

const examples: Record<string, () => ReactNode> = {
    accordion: () => (
        <Accordion type="single" collapsible defaultValue="shipping">
            <AccordionItem value="shipping">
                <AccordionTrigger>Shipping</AccordionTrigger>
                <AccordionContent>
                    Orders ship within two days.
                </AccordionContent>
            </AccordionItem>
            <AccordionItem value="returns">
                <AccordionTrigger>Returns</AccordionTrigger>
                <AccordionContent>Return within 30 days.</AccordionContent>
            </AccordionItem>
        </Accordion>
    ),
    'alert-dialog': () => (
        <AlertDialog open>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete this invoice?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction>Delete</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    ),
    alert: () => (
        <Alert>
            <InboxIcon />
            <AlertTitle>New order</AlertTitle>
            <AlertDescription>
                Order #1042 is waiting for review.
            </AlertDescription>
        </Alert>
    ),
    'aspect-ratio': () => (
        <AspectRatio ratio={16 / 9} className="rounded-xl bg-muted">
            <PlaceholderPattern className="size-full stroke-neutral-900/20" />
        </AspectRatio>
    ),
    attachment: () => (
        <Attachment>
            <AttachmentMedia>
                <FileTextIcon />
            </AttachmentMedia>
            <AttachmentContent>
                <AttachmentTitle>invoice-1042.pdf</AttachmentTitle>
                <AttachmentDescription>240 KB</AttachmentDescription>
            </AttachmentContent>
        </Attachment>
    ),
    avatar: () => (
        <Avatar>
            <AvatarFallback>TO</AvatarFallback>
        </Avatar>
    ),
    badge: () => (
        <div className="flex gap-2">
            <Badge>Paid</Badge>
            <Badge variant="secondary">Draft</Badge>
            <Badge variant="destructive">Overdue</Badge>
            <Badge variant="outline">Sent</Badge>
        </div>
    ),
    breadcrumb: () => (
        <Breadcrumb>
            <BreadcrumbList>
                <BreadcrumbItem>
                    <BreadcrumbLink href="#">Home</BreadcrumbLink>
                </BreadcrumbItem>
                <BreadcrumbSeparator />
                <BreadcrumbItem>
                    <BreadcrumbPage>Invoices</BreadcrumbPage>
                </BreadcrumbItem>
            </BreadcrumbList>
        </Breadcrumb>
    ),
    bubble: () => (
        <BubbleGroup>
            <Bubble>
                <BubbleContent>Is the invoice ready?</BubbleContent>
            </Bubble>
            <Bubble align="end">
                <BubbleContent>Yes, sent it this morning.</BubbleContent>
            </Bubble>
        </BubbleGroup>
    ),
    'button-group': () => (
        <ButtonGroup>
            <Button variant="outline">Day</Button>
            <Button variant="outline">Week</Button>
            <Button variant="outline">Month</Button>
        </ButtonGroup>
    ),
    button: () => (
        <div className="flex flex-wrap gap-2">
            <Button>Save</Button>
            <Button variant="secondary">Preview</Button>
            <Button variant="outline">Cancel</Button>
            <Button variant="ghost">Skip</Button>
            <Button variant="destructive">Delete</Button>
            <Button variant="link">Learn more</Button>
            <Button size="icon" aria-label="Add">
                <PlusIcon />
            </Button>
        </div>
    ),
    calendar: () => (
        <Calendar
            mode="single"
            selected={new Date(2026, 11, 20)}
            defaultMonth={new Date(2026, 11, 1)}
            className="rounded-xl border"
        />
    ),
    card: () => (
        <Card>
            <CardHeader>
                <CardTitle>Revenue</CardTitle>
                <CardDescription>This month</CardDescription>
            </CardHeader>
            <CardContent>$12,400</CardContent>
        </Card>
    ),
    carousel: () => (
        <Carousel className="mx-12">
            <CarouselContent>
                {[1, 2, 3].map((slide) => (
                    <CarouselItem key={slide}>
                        <div className="flex h-32 items-center justify-center rounded-xl border">
                            Slide {slide}
                        </div>
                    </CarouselItem>
                ))}
            </CarouselContent>
            <CarouselPrevious />
            <CarouselNext />
        </Carousel>
    ),
    chart: () => (
        <ChartContainer config={chartConfig} className="h-48 w-full">
            <BarChart accessibilityLayer data={chartData}>
                <XAxis dataKey="month" />
                <Bar dataKey="orders" fill="var(--color-orders)" />
            </BarChart>
        </ChartContainer>
    ),
    checkbox: () => (
        <div className="flex items-center gap-2">
            <Checkbox id="gallery-terms" defaultChecked />
            <Label htmlFor="gallery-terms">Accept the terms</Label>
        </div>
    ),
    collapsible: () => (
        <Collapsible defaultOpen>
            <CollapsibleTrigger asChild>
                <Button variant="outline">Order details</Button>
            </CollapsibleTrigger>
            <CollapsibleContent className="pt-2 text-sm">
                Three items, shipped by courier.
            </CollapsibleContent>
        </Collapsible>
    ),
    combobox: () => (
        <Combobox items={fruits} defaultOpen>
            <ComboboxInput placeholder="Pick a fruit" aria-label="Fruit" />
            <ComboboxContent>
                <ComboboxEmpty>No fruit found.</ComboboxEmpty>
                <ComboboxList>
                    {(fruit: string) => (
                        <ComboboxItem key={fruit} value={fruit}>
                            {fruit}
                        </ComboboxItem>
                    )}
                </ComboboxList>
            </ComboboxContent>
        </Combobox>
    ),
    command: () => (
        <Command className="rounded-xl border">
            <CommandInput placeholder="Search…" />
            <CommandList>
                <CommandEmpty>No results.</CommandEmpty>
                <CommandGroup heading="Pages">
                    <CommandItem>Invoices</CommandItem>
                    <CommandItem>Customers</CommandItem>
                </CommandGroup>
            </CommandList>
        </Command>
    ),
    'context-menu': () => <OpenContextMenu />,
    dialog: () => (
        <Dialog open>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Edit customer</DialogTitle>
                    <DialogDescription>
                        Change the name shown on invoices.
                    </DialogDescription>
                </DialogHeader>
                <Input aria-label="Customer name" defaultValue="Acme Ltd" />
                <DialogFooter>
                    <Button>Save</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    ),
    direction: () => (
        <DirectionProvider dir="ltr">
            <p className="text-sm">Text laid out left to right.</p>
        </DirectionProvider>
    ),
    drawer: () => (
        <Drawer open>
            <DrawerContent>
                <DrawerHeader>
                    <DrawerTitle>Filters</DrawerTitle>
                    <DrawerDescription>
                        Narrow the invoice list.
                    </DrawerDescription>
                </DrawerHeader>
            </DrawerContent>
        </Drawer>
    ),
    'dropdown-menu': () => (
        <DropdownMenu open>
            <DropdownMenuTrigger asChild>
                <Button variant="outline">Account</Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent>
                <DropdownMenuLabel>Taylor Otwell</DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem>Settings</DropdownMenuItem>
                <DropdownMenuItem>Log out</DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    ),
    empty: () => (
        <Empty>
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <InboxIcon />
                </EmptyMedia>
                <EmptyTitle>No invoices yet</EmptyTitle>
                <EmptyDescription>
                    Invoices you create show up here.
                </EmptyDescription>
            </EmptyHeader>
        </Empty>
    ),
    field: () => (
        <FieldGroup>
            <Field>
                <FieldLabel htmlFor="gallery-email">Email</FieldLabel>
                <Input id="gallery-email" type="email" />
                <FieldDescription>We send invoices here.</FieldDescription>
            </Field>
        </FieldGroup>
    ),
    'hover-card': () => (
        <HoverCard open>
            <HoverCardTrigger asChild>
                <Button variant="link">@taylor</Button>
            </HoverCardTrigger>
            <HoverCardContent>Creator of Laravel.</HoverCardContent>
        </HoverCard>
    ),
    icon: () => (
        <div className="flex items-center gap-2 text-sm">
            <Icon iconNode={StarIcon} className="size-4" />
            Starred
        </div>
    ),
    'input-group': () => (
        <InputGroup>
            <InputGroupAddon>
                <SearchIcon />
            </InputGroupAddon>
            <InputGroupInput
                placeholder="Search invoices"
                aria-label="Search"
            />
        </InputGroup>
    ),
    'input-otp': () => (
        <InputOTP maxLength={6} aria-label="One-time code">
            <InputOTPGroup>
                {[0, 1, 2, 3, 4, 5].map((index) => (
                    <InputOTPSlot key={index} index={index} />
                ))}
            </InputOTPGroup>
        </InputOTP>
    ),
    input: () => <Input aria-label="Company name" placeholder="Acme Ltd" />,
    item: () => (
        <Item variant="outline">
            <ItemContent>
                <ItemTitle>Acme Ltd</ItemTitle>
                <ItemDescription>3 open invoices</ItemDescription>
            </ItemContent>
        </Item>
    ),
    kbd: () => (
        <p className="text-sm">
            Press <Kbd>⌘K</Kbd> to search.
        </p>
    ),
    label: () => (
        <div className="grid gap-2">
            <Label htmlFor="gallery-label">Notes</Label>
            <Input id="gallery-label" />
        </div>
    ),
    marker: () => (
        <Marker>
            <MarkerIcon>
                <HomeIcon />
            </MarkerIcon>
            <MarkerContent>Head office</MarkerContent>
        </Marker>
    ),
    menubar: () => (
        <Menubar value="file">
            <MenubarMenu value="file">
                <MenubarTrigger>File</MenubarTrigger>
                <MenubarContent>
                    <MenubarItem>New invoice</MenubarItem>
                    <MenubarItem>Export</MenubarItem>
                </MenubarContent>
            </MenubarMenu>
            <MenubarMenu value="edit">
                <MenubarTrigger>Edit</MenubarTrigger>
                <MenubarContent>
                    <MenubarItem>Undo</MenubarItem>
                </MenubarContent>
            </MenubarMenu>
        </Menubar>
    ),
    'message-scroller': () => (
        <MessageScrollerProvider>
            <MessageScroller className="h-48 rounded-xl border">
                <MessageScrollerViewport>
                    <MessageScrollerContent>
                        {['Hello', 'Is the invoice ready?', 'Sent it.'].map(
                            (text) => (
                                <MessageScrollerItem key={text}>
                                    <p className="p-2 text-sm">{text}</p>
                                </MessageScrollerItem>
                            ),
                        )}
                    </MessageScrollerContent>
                </MessageScrollerViewport>
            </MessageScroller>
        </MessageScrollerProvider>
    ),
    message: () => (
        <MessageGroup>
            <Message>
                <MessageAvatar>
                    <Avatar>
                        <AvatarFallback>TO</AvatarFallback>
                    </Avatar>
                </MessageAvatar>
                <MessageContent>The invoice is ready.</MessageContent>
            </Message>
        </MessageGroup>
    ),
    'navigation-menu': () => (
        <NavigationMenu value="products">
            <NavigationMenuList>
                <NavigationMenuItem value="products">
                    <NavigationMenuTrigger>Products</NavigationMenuTrigger>
                    <NavigationMenuContent>
                        <NavigationMenuLink href="#">
                            Invoices
                        </NavigationMenuLink>
                        <NavigationMenuLink href="#">
                            Payments
                        </NavigationMenuLink>
                    </NavigationMenuContent>
                </NavigationMenuItem>
            </NavigationMenuList>
        </NavigationMenu>
    ),
    pagination: () => (
        <Pagination>
            <PaginationContent>
                <PaginationItem>
                    <PaginationPrevious href="#" />
                </PaginationItem>
                <PaginationItem>
                    <PaginationLink href="#" isActive>
                        1
                    </PaginationLink>
                </PaginationItem>
                <PaginationItem>
                    <PaginationLink href="#">2</PaginationLink>
                </PaginationItem>
                <PaginationItem>
                    <PaginationNext href="#" />
                </PaginationItem>
            </PaginationContent>
        </Pagination>
    ),
    'placeholder-pattern': () => (
        <div className="relative h-32 overflow-hidden rounded-xl border">
            <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20" />
        </div>
    ),
    popover: () => (
        <Popover open>
            <PopoverTrigger asChild>
                <Button variant="outline">Due date</Button>
            </PopoverTrigger>
            <PopoverContent>Invoices are due in 30 days.</PopoverContent>
        </Popover>
    ),
    progress: () => <Progress value={60} aria-label="Upload progress" />,
    'radio-group': () => (
        <RadioGroup defaultValue="monthly">
            <div className="flex items-center gap-2">
                <RadioGroupItem value="monthly" id="gallery-monthly" />
                <Label htmlFor="gallery-monthly">Monthly</Label>
            </div>
            <div className="flex items-center gap-2">
                <RadioGroupItem value="yearly" id="gallery-yearly" />
                <Label htmlFor="gallery-yearly">Yearly</Label>
            </div>
        </RadioGroup>
    ),
    resizable: () => (
        <ResizablePanelGroup
            orientation="horizontal"
            className="rounded-xl border"
        >
            <ResizablePanel defaultSize="50%">
                <div className="p-4 text-sm">Invoices</div>
            </ResizablePanel>
            <ResizableHandle withHandle />
            <ResizablePanel defaultSize="50%">
                <div className="p-4 text-sm">Details</div>
            </ResizablePanel>
        </ResizablePanelGroup>
    ),
    'scroll-area': () => (
        <ScrollArea className="h-32 rounded-xl border">
            <div className="p-4 text-sm">
                {Array.from({ length: 20 }, (_, index) => (
                    <p key={index}>Invoice #{1000 + index}</p>
                ))}
            </div>
        </ScrollArea>
    ),
    select: () => (
        <Select open defaultValue="paid">
            <SelectTrigger aria-label="Status">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="paid">Paid</SelectItem>
                <SelectItem value="draft">Draft</SelectItem>
            </SelectContent>
        </Select>
    ),
    separator: () => (
        <div className="text-sm">
            <p>Invoices</p>
            <Separator className="my-2" />
            <p>Payments</p>
        </div>
    ),
    sheet: () => (
        <Sheet open>
            <SheetContent>
                <SheetHeader>
                    <SheetTitle>Customer</SheetTitle>
                    <SheetDescription>Acme Ltd, since 2024.</SheetDescription>
                </SheetHeader>
            </SheetContent>
        </Sheet>
    ),
    sidebar: () => (
        <SidebarProvider className="min-h-0">
            <Sidebar collapsible="none" className="rounded-xl border">
                <SidebarContent>
                    <SidebarGroup>
                        <SidebarGroupLabel>Workspace</SidebarGroupLabel>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                <SidebarMenuItem>
                                    <SidebarMenuButton isActive>
                                        <InboxIcon />
                                        <span>Invoices</span>
                                    </SidebarMenuButton>
                                    <SidebarMenuBadge>12</SidebarMenuBadge>
                                </SidebarMenuItem>
                                <SidebarMenuItem>
                                    <SidebarMenuButton>
                                        <SettingsIcon />
                                        <span>Settings</span>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </SidebarGroup>
                </SidebarContent>
            </Sidebar>
        </SidebarProvider>
    ),
    skeleton: () => <Skeleton className="h-8 w-48" />,
    slider: () => <Slider defaultValue={[40]} max={100} aria-label="Volume" />,
    sonner: () => <ShowToast />,
    spinner: () => <Spinner />,
    switch: () => (
        <div className="flex items-center gap-2">
            <Switch id="gallery-switch" defaultChecked />
            <Label htmlFor="gallery-switch">Email me receipts</Label>
        </div>
    ),
    table: () => (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Invoice</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead className="text-right">Amount</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow>
                    <TableCell>#1042</TableCell>
                    <TableCell>Paid</TableCell>
                    <TableCell className="text-right">$250.00</TableCell>
                </TableRow>
            </TableBody>
        </Table>
    ),
    tabs: () => (
        <Tabs defaultValue="open">
            <TabsList>
                <TabsTrigger value="open">Open</TabsTrigger>
                <TabsTrigger value="paid">Paid</TabsTrigger>
            </TabsList>
            <TabsContent value="open" className="text-sm">
                Three open invoices.
            </TabsContent>
            <TabsContent value="paid" className="text-sm">
                Ten paid invoices.
            </TabsContent>
        </Tabs>
    ),
    textarea: () => <Textarea aria-label="Notes" placeholder="Add a note" />,
    'toggle-group': () => (
        <ToggleGroup type="single" defaultValue="list" aria-label="View">
            <ToggleGroupItem value="list">List</ToggleGroupItem>
            <ToggleGroupItem value="grid">Grid</ToggleGroupItem>
        </ToggleGroup>
    ),
    toggle: () => (
        <Toggle aria-label="Bold">
            <BoldIcon />
        </Toggle>
    ),
    tooltip: () => (
        <Tooltip open>
            <TooltipTrigger asChild>
                <Button variant="outline" size="icon" aria-label="Next">
                    <ChevronRightIcon />
                </Button>
            </TooltipTrigger>
            <TooltipContent>Next page</TooltipContent>
        </Tooltip>
    ),
};

export default function ComponentGallery({ component }: { component: string }) {
    const example = examples[component];

    return (
        <>
            <Head title={`Component: ${component}`} />
            <div className="flex flex-col gap-4 p-4">
                <h1 className="text-lg font-medium">{component}</h1>
                {example ? example() : <p>No example for {component}.</p>}
            </div>
        </>
    );
}
