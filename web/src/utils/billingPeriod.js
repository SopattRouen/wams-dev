// The period work is entered in: the newest open one (options come newest
// first). When last month is closed and this month opened, lists start here.
export const currentPeriodId = (periods) => (periods.find((p) => !p.is_closed) ?? periods[0])?.id ?? null;

// Each branch has its own periods: with a branch picked, only its periods.
export const periodsOfBranch = (periods, branchId) => (branchId ? periods.filter((p) => p.branch_id === Number(branchId)) : periods);
