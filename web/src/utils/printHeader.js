// The header of a printed sheet. Each branch prints its own invoice: its
// own name, logo, address and phones; whatever a branch leaves empty comes
// from the company (Master data → Company Information). With no branch (a
// report over every branch) it is the company's.
export const printHeader = (company, branch) => ({
  name: branch?.name_kh || company?.name_kh || "",
  // Kept for the sheets' template: the branch name is the title now.
  branchName: "",
  logo: branch?.logo_path || company?.logo_path || "",
  address: branch?.address_kh || company?.address_kh || "",
  phones: branch?.phones || company?.phones || "",
});
