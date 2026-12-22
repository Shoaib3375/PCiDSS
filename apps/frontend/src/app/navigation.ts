export interface NavigationItem {
  label: string
  /** Route name of a built section. Planned sections have none and render as disabled. */
  routeName?: string
}

/** Main workspace navigation, in the order defined by the frontend architecture. */
export const navigation: readonly NavigationItem[] = [
  { label: 'Dashboard', routeName: 'dashboard' },
  { label: 'Compliance' },
  { label: 'Assessments' },
  { label: 'Evidence' },
  { label: 'Assets' },
  { label: 'Security Scans' },
  { label: 'Findings' },
  { label: 'Remediation' },
  { label: 'Reports' },
  { label: 'Team Members' },
  { label: 'Settings' },
]
