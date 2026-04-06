export type Role = 'ADMIN' | 'CLIENT'

export type ActivityType = 'BACKLINK' | 'TECHNICAL' | 'CONTENT' | 'RANKING' | 'OTHER'

export interface User {
  id: string
  email: string
  name?: string | null
  role: Role
  clientId?: string | null
  createdAt: Date
}

export interface Client {
  id: string
  name: string
  domain: string
  createdAt: Date
  _count?: {
    keywords: number
    users: number
  }
}

export interface Keyword {
  id: string
  keyword: string
  clientId: string
  currentPosition?: number | null
  previousPosition?: number | null
  url?: string | null
  createdAt: Date
}

export interface RankingHistory {
  id: string
  keywordId: string
  position: number
  date: Date
}

export interface GSCData {
  id: string
  clientId: string
  clicks: number
  impressions: number
  ctr: number
  position: number
  date: Date
  query?: string | null
  page?: string | null
}

export interface Activity {
  id: string
  clientId: string
  type: ActivityType
  description: string
  createdAt: Date
}

export interface Report {
  id: string
  clientId: string
  title: string
  month: number
  year: number
  pdfUrl?: string | null
  createdAt: Date
}

export interface MetricCardData {
  label: string
  value: string | number
  change?: number
  icon: string
  color?: string
}

export interface GSCMetrics {
  totalClicks: number
  totalImpressions: number
  avgCtr: number
  avgPosition: number
  clicksChange: number
  impressionsChange: number
  ctrChange: number
  positionChange: number
}

export interface ChartDataPoint {
  date: string
  clicks: number
  impressions: number
  ctr: number
  position: number
}

export interface KeywordWithHistory extends Keyword {
  rankingHistory?: RankingHistory[]
  positionChange?: number
}

export interface DashboardData {
  metrics: GSCMetrics
  chartData: ChartDataPoint[]
  recentActivity: Activity[]
  topKeywords: KeywordWithHistory[]
  reportCount: number
}

export interface QueryData {
  query: string
  clicks: number
  impressions: number
  ctr: number
  position: number
}

export interface PageData {
  page: string
  clicks: number
  impressions: number
  ctr: number
  position: number
}

// NextAuth session extension
declare module 'next-auth' {
  interface Session {
    user: {
      id: string
      email: string
      name?: string | null
      role: Role
      clientId?: string | null
    }
  }

  interface User {
    id: string
    email: string
    name?: string | null
    role: Role
    clientId?: string | null
  }
}

declare module 'next-auth/jwt' {
  interface JWT {
    id: string
    role: Role
    clientId?: string | null
  }
}
